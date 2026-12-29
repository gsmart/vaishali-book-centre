<?php

namespace App\Services;

use App\Enums\RequestFileKind;
use App\Enums\RequestStatus;
use App\Mail\RequestUpdate;
use App\Models\Activity;
use App\Models\DesignerProfile;
use App\Models\DesignRequest;
use App\Models\DesignRequestMessage;
use App\Models\User;
use App\Support\Money;
use App\Support\PreviewImage;
use App\Support\PrivateFiles;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * The steps of a design request, from the form to the delivered files. Every step checks where the
 * request stands on a locked row, so two people clicking at once cannot skip or repeat one.
 * VBC is always in the middle: customer and designer never see each other's details or messages.
 */
class DesignRequests
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $references
     */
    public function create(array $data, array $references, ?User $customer, bool $isTest): DesignRequest
    {
        $files = array_map($this->storeReference(...), $references);

        $request = DB::transaction(function () use ($data, $files, $customer, $isTest) {
            $request = new DesignRequest($data);
            $request->forceFill(['user_id' => $customer?->id, 'is_test' => $isTest, 'last_incoming_at' => now()])->save();
            $request->files()->createMany(array_map(fn (array $file) => $file + [
                'kind' => RequestFileKind::Reference, 'uploaded_by' => auth()->id(), 'customer_at' => now(),
            ], $files));
            $this->log($request, 'Received');

            return $request;
        });

        $this->tellTeam($request, 'New design request');
        $this->tellCustomer($request, 'We have your design request', 'Thank you. We will check your request, find a suitable designer and send you a quote.');

        return $request;
    }

    /**
     * Chooses the designer and what they get to see.
     *
     * @param  array<int, int>  $references  ids of the customer's files to share with the designer
     */
    public function assign(DesignRequest $request, ?DesignerProfile $designer, ?string $brief, array $references): void
    {
        $isNew = $designer && $designer->id !== $request->designer_id;

        $this->change($request, $this->openStatuses(), function () use ($request, $designer, $brief, $references) {
            $before = $request->designer_id;
            $request->forceFill(['designer_id' => $designer?->id, 'designer_brief' => $brief])->save();
            $request->files()->where('kind', RequestFileKind::Reference)->update(['designer_at' => null]);
            $request->files()->where('kind', RequestFileKind::Reference)->whereKey($references)->update(['designer_at' => now()]);

            if ($before !== $designer?->id) {
                $this->log($request, $designer ? "Assigned to {$designer->code()} ({$designer->user->name})" : 'Designer removed');
            }
        });

        if ($isNew) {
            $this->tellDesigner($request, 'A design job for you', 'VBC has a job for you. Please read it and tell us if you are available. Do not start until we ask you to.');
        }
    }

    /** @param  array<string, mixed>  $quote */
    public function quote(DesignRequest $request, array $quote): void
    {
        $this->change($request, [RequestStatus::New, RequestStatus::Quoted, RequestStatus::Accepted], function () use ($request, $quote) {
            $request->forceFill($quote + [
                'status' => RequestStatus::Quoted, 'quoted_at' => now(), 'accepted_at' => null, 'accepted_name' => null,
            ])->save();
            $this->log($request, 'Quote sent: '.Money::format($request->price_paise));
        });

        $this->tellCustomer($request, 'Your quote is ready', 'Your quote for a custom design is ready. Please open the page to read and accept it.');
    }

    /** $note: why the team accepts it for the customer. Without one the customer did it on their page. */
    public function accept(DesignRequest $request, string $name, ?string $note = null): void
    {
        $this->change($request, [RequestStatus::Quoted], function () use ($request, $name, $note) {
            if ($note === null && $request->quoteHasExpired()) {
                $this->refuse('This quote has expired. Please send us a message and we will renew it.');
            }

            $request->forceFill(['status' => RequestStatus::Accepted, 'accepted_at' => now(), 'accepted_name' => $name])->save();
            $this->log($request, $note === null ? "Quote accepted by {$name}" : "Quote accepted for the customer ({$name})", $note);
            $note === null && $this->markIncoming($request);
        });

        $note === null && $this->tellTeam($request, 'Quote accepted');
    }

    public function start(DesignRequest $request, ?string $note = null): void
    {
        $this->change($request, [RequestStatus::Accepted], function () use ($request, $note) {
            $this->needReason($request->missingToStart(), $note, 'start');
            $request->forceFill([
                'status' => RequestStatus::Designing,
                'started_at' => now(),
                'due_on' => now(config('vbc.timezone'))->addDays((int) $request->days)->toDateString(),
            ])->save();
            $this->log($request, 'Work started', $note);
        });

        $this->tellDesigner($request, 'Please start the design', 'The customer accepted the quote. Please start now and upload your design on the job page.');
        $this->tellCustomer($request, 'Work on your design has started', 'The designer has started. We will tell you when there is something to look at.');
    }

    /**
     * Shows designs to the customer.
     *
     * @param  array<int, int>  $files
     */
    public function share(DesignRequest $request, array $files, ?string $message, User $by): void
    {
        $this->change($request, [RequestStatus::Designing, RequestStatus::Review], function () use ($request, $files, $message, $by) {
            $shared = $request->files()->where('kind', RequestFileKind::Concept)->whereNull('customer_at')->whereKey($files)->update(['customer_at' => now()]);
            $shared || $this->refuse('Choose at least one design the customer has not seen yet.');
            $request->forceFill(['status' => RequestStatus::Review])->save();
            $message && $this->write($request, DesignRequestMessage::CUSTOMER, $message, true, $by);
            $this->log($request, "Showed {$shared} ".str('design')->plural($shared).' to the customer');
        });

        $this->tellCustomer($request, 'Your design is ready to look at', 'Please open the page to see it, then approve it or tell us what to change.');
    }

    /** Another round. The customer has the number of rounds in the quote; the team can allow more with a reason. */
    public function askForChanges(DesignRequest $request, string $what, bool $byCustomer): void
    {
        $this->change($request, [RequestStatus::Review], function () use ($request, $what, $byCustomer) {
            if ($byCustomer && ! $request->hasRevisionsLeft()) {
                $this->refuse('The rounds of changes in your quote are used up. Please send us a message instead.');
            }

            $request->forceFill(['status' => RequestStatus::Designing, 'revisions_used' => $request->revisions_used + 1])->save();
            $this->log($request, "Changes asked for (round {$request->revisions_used} of {$request->revisions})", $byCustomer ? null : $what);

            if ($byCustomer) {
                $this->write($request, DesignRequestMessage::CUSTOMER, $what, false, auth()->user());
                $this->markIncoming($request);
            }
        });

        $byCustomer && $this->tellTeam($request, 'The customer asked for changes');
    }

    public function approveDesign(DesignRequest $request, ?string $note = null): void
    {
        $this->change($request, [RequestStatus::Review], function () use ($request, $note) {
            $request->forceFill(['status' => RequestStatus::Approved, 'design_approved_at' => now()])->save();
            $this->log($request, $note === null ? 'Design approved by the customer' : 'Design approved for the customer', $note);
            $note === null && $this->markIncoming($request);
        });

        $note === null && $this->tellTeam($request, 'Design approved');
        $this->tellDesigner($request, 'Your design is approved', 'The customer approved the design. Please upload the final files on the job page.');
    }

    public function deliver(DesignRequest $request, ?string $note = null): void
    {
        $this->change($request, [RequestStatus::Approved], function () use ($request, $note) {
            $this->needReason($request->missingToDeliver(), $note, 'release the files');
            $request->files()->where('kind', RequestFileKind::Final)->update(['customer_at' => now()]);
            $request->forceFill(['status' => RequestStatus::Delivered, 'delivered_at' => now()])->save();
            $this->log($request, 'Files released to the customer', $note);
        });

        $this->tellCustomer($request, 'Your design files are ready', 'Please open the page to download your files, and keep a copy of them.');
    }

    /** VBC paid the designer. */
    public function settle(DesignRequest $request, ?string $note = null): void
    {
        $this->change($request, [RequestStatus::Delivered], function () use ($request, $note) {
            ($request->designer_id && ! $request->settled_at) || $this->refuse('There is no open payment to a designer.');
            $request->forceFill(['settled_at' => now()])->save();
            $this->log($request, 'Designer paid: '.Money::format($request->designerFeePaise()), $note);
        });
    }

    public function cancel(DesignRequest $request, string $note): void
    {
        $this->change($request, $this->openStatuses(), function () use ($request, $note) {
            $request->forceFill(['previous_status' => $request->status, 'status' => RequestStatus::Cancelled])->save();
            $this->log($request, 'Cancelled', $note);
        });

        $this->tellCustomer($request, 'Your design request is cancelled', 'Your design request is cancelled. Please contact us if you did not expect this.');
        $this->tellDesigner($request, 'A design job is cancelled', 'This job is cancelled. Please stop work on it.');
    }

    public function reopen(DesignRequest $request, ?string $note = null): void
    {
        $this->change($request, [RequestStatus::Cancelled], function () use ($request, $note) {
            $request->forceFill(['status' => $request->previous_status ?? RequestStatus::New, 'previous_status' => null])->save();
            $this->log($request, 'Opened again', $note);
        });
    }

    /** Someone writes to VBC, or VBC writes to them. */
    public function message(DesignRequest $request, string $thread, string $body, bool $fromTeam, ?User $by): void
    {
        DB::transaction(function () use ($request, $thread, $body, $fromTeam, $by) {
            $this->write($request, $thread, $body, $fromTeam, $by);
            $fromTeam || $this->markIncoming($request);
        });

        match (true) {
            ! $fromTeam => $this->tellTeam($request, "New message from the {$thread}"),
            $thread === DesignRequestMessage::CUSTOMER => $this->tellCustomer($request, 'A message about your design request', 'We sent you a message. Please open the page to read and answer it.'),
            default => $this->tellDesigner($request, 'A message about your job', 'VBC sent you a message. Please open the job to read and answer it.'),
        };
    }

    /**
     * The designer or the team adds designs or final files.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function addWork(DesignRequest $request, RequestFileKind $kind, array $files, ?string $url, User $by): void
    {
        $folder = $this->folder();
        $stored = array_map(fn (UploadedFile $file) => $kind === RequestFileKind::Concept
            ? PrivateFiles::storeImage(PreviewImage::make($file, 'files'), $file, $folder)
            : PrivateFiles::store($file, $folder), $files);

        if ($url) {
            $stored[] = ['url' => $url, 'name' => (string) parse_url($url, PHP_URL_HOST)];
        }

        $this->change($request, $this->statusesFor($kind, $by), function () use ($request, $kind, $stored, $by) {
            $released = $request->status === RequestStatus::Delivered ? now() : null;
            $request->files()->createMany(array_map(fn (array $file) => $file + [
                'kind' => $kind, 'uploaded_by' => $by->id, 'designer_at' => now(), 'customer_at' => $released,
            ], $stored));
            $this->log($request, 'Added '.count($stored).' '.strtolower(str($kind->label())->plural(count($stored))->toString()));
            $by->isTeam() || $this->markIncoming($request);
        });

        $by->isTeam() || $this->tellTeam($request, 'New files from the designer');
    }

    /** @return array<int, RequestStatus> when files of this kind can be added by this person */
    public function statusesFor(RequestFileKind $kind, User $by): array
    {
        return match ($kind) {
            RequestFileKind::Reference => [],
            RequestFileKind::Concept => [RequestStatus::Designing, RequestStatus::Review],
            RequestFileKind::Final => [
                RequestStatus::Designing, RequestStatus::Review, RequestStatus::Approved,
                ...($by->isTeam() ? [RequestStatus::Delivered] : []),
            ],
        };
    }

    /** @return array{path: string, name: string, size: int} */
    private function storeReference(UploadedFile $file): array
    {
        return $file->extension() === 'pdf'
            ? PrivateFiles::store($file, $this->folder())
            : PrivateFiles::storeImage(PreviewImage::clean($file, 'references'), $file, $this->folder());
    }

    private function folder(): string
    {
        return 'design-requests/'.now()->format('Y-m');
    }

    /** @return array<int, RequestStatus> */
    private function openStatuses(): array
    {
        return array_values(array_filter(RequestStatus::cases(), fn (RequestStatus $status) => ! $status->isClosed()));
    }

    /** @param  array<int, RequestStatus>  $from  statuses this step is possible in */
    private function change(DesignRequest $request, array $from, callable $change): void
    {
        DB::transaction(function () use ($request, $from, $change) {
            $current = DesignRequest::lockForUpdate()->findOrFail($request->id);
            $request->setRawAttributes($current->getAttributes(), true)->unsetRelations();

            in_array($request->status, $from, true) || $this->refuse('This request has moved on since you opened the page. Please check it and try again.');
            $change();
        });

        $request->unsetRelations();
    }

    /** @param  array<int, string>  $missing */
    private function needReason(array $missing, ?string $note, string $action): void
    {
        if ($missing && blank($note)) {
            $this->refuse(ucfirst(implode(' and ', $missing)).". To {$action} anyway, write a reason.");
        }
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['step' => $message]);
    }

    private function write(DesignRequest $request, string $thread, string $body, bool $fromTeam, ?User $by): void
    {
        $request->messages()->create(['thread' => $thread, 'body' => $body, 'from_team' => $fromTeam, 'user_id' => $by?->id]);
    }

    private function markIncoming(DesignRequest $request): void
    {
        $request->forceFill(['last_incoming_at' => now()])->save();
    }

    private function log(DesignRequest $request, string $what, ?string $note = null): void
    {
        Activity::record("{$request->code()}: {$what}", $request, $note, $request->name);
    }

    private function tellTeam(DesignRequest $request, string $subject): void
    {
        $this->send($this->settings->enquiryEmail(), new RequestUpdate($request, "{$subject}: {$request->code()}", 'Open the request to see it.', route('admin.requests.show', $request)));
    }

    private function tellCustomer(DesignRequest $request, string $subject, string $text): void
    {
        $this->send($request->email, new RequestUpdate($request, $subject, $text, $request->trackingUrl()));
    }

    private function tellDesigner(DesignRequest $request, string $subject, string $text): void
    {
        $this->send($request->designer?->user->email, new RequestUpdate($request, $subject, $text, route('admin.requests.show', $request)));
    }

    private function send(?string $to, RequestUpdate $mail): void
    {
        if ($to) {
            Mail::to($to)->send($mail);
        }
    }
}
