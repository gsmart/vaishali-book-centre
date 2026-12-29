<?php

namespace App\Services;

use App\Enums\ProfileStatus;
use App\Mail\ProfileReviewed;
use App\Mail\ProfileSubmitted;
use App\Models\Activity;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Support\Settings;
use App\Support\Uploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** The steps of a designer profile. Every decision and every change made by the team is logged. */
class DesignerProfiles
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * Saves the working copy. The page visitors see does not change until it is approved.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos  photos to add
     * @param  array<int, string>  $remove  paths of photos to take out
     */
    public function save(DesignerProfile $profile, array $data, array $photos, array $remove, User $by): void
    {
        $added = array_map(fn (UploadedFile $photo) => Uploads::storePreview($photo, 'designers'), $photos);

        $this->change($profile, function () use ($profile, $data, $added, $remove, $by) {
            $profile->fill($data);
            $profile->portfolio = array_values([...array_diff($profile->portfolio ?? [], $remove), ...$added]);

            if ($profile->isDirty(DesignerProfile::CONTENT) && $profile->status === ProfileStatus::Approved) {
                $profile->status = ProfileStatus::Draft;
            }

            $changed = array_keys($profile->getDirty());
            $profile->save();

            if ($changed && ! $by->is($profile->user)) {
                $this->log("Changed the profile of {$this->name($profile)}: ".implode(', ', $changed), $profile);
            }
        });
    }

    /** The designer sends it in and agrees to it being shown. */
    public function submit(DesignerProfile $profile, User $by): void
    {
        $this->change($profile, function () use ($profile, $by) {
            $profile->forceFill([
                'status' => ProfileStatus::Waiting,
                'submitted_at' => now(),
                'consented_at' => now(),
                'consent_recorded_by' => $by->id,
            ])->save();
            $this->log("Sent the profile of {$this->name($profile)} for approval", $profile);
        });

        if ($to = $this->settings->enquiryEmail()) {
            Mail::to($to)->send(new ProfileSubmitted($profile));
        }
    }

    public function withdraw(DesignerProfile $profile): void
    {
        $this->change($profile, function () use ($profile) {
            $profile->forceFill(['status' => ProfileStatus::Draft])->save();
            $this->log("Took back the profile of {$this->name($profile)} to edit it", $profile);
        });
    }

    /** Puts the working copy on the site. Works from any status, so the team can help a designer who is stuck. */
    public function approve(DesignerProfile $profile, User $by, ?string $note = null): void
    {
        $this->change($profile, function () use ($profile, $by, $note) {
            $wasSent = $profile->status === ProfileStatus::Waiting;

            if (! $profile->consented_at) {
                $profile->forceFill(['consented_at' => now(), 'consent_recorded_by' => $by->id]);
            }

            $profile->forceFill([
                'status' => ProfileStatus::Approved,
                'review_note' => null,
                'reviewed_at' => now(),
                'published' => $profile->content(),
                'published_at' => $profile->published_at ?? now(),
            ])->save();
            $this->log('Approved the profile of '.$this->name($profile).($wasSent ? '' : ' without it being sent in'), $profile, $note);
        });

        Mail::to($profile->user->email)->send(new ProfileReviewed($profile));
    }

    /** Ask for changes or reject. A version that is already on the site stays there. */
    public function sendBack(DesignerProfile $profile, ProfileStatus $status, string $note): void
    {
        $this->change($profile, function () use ($profile, $status, $note) {
            $profile->forceFill(['status' => $status, 'review_note' => $note, 'reviewed_at' => now()])->save();
            $this->log(($status === ProfileStatus::Rejected ? 'Rejected' : 'Asked for changes to')." the profile of {$this->name($profile)}", $profile, $note);
        });

        Mail::to($profile->user->email)->send(new ProfileReviewed($profile));
    }

    /** Takes the page and the designer's designs off the site. New consent is needed to show them again. */
    public function unpublish(DesignerProfile $profile, ?string $note = null): void
    {
        $this->change($profile, function () use ($profile, $note) {
            $profile->forceFill([
                'published' => null, 'published_at' => null, 'consented_at' => null, 'consent_recorded_by' => null,
                'status' => $profile->status === ProfileStatus::Approved ? ProfileStatus::Draft : $profile->status,
            ])->save();
            $this->log("Took the profile of {$this->name($profile)} off the site", $profile, $note);
        });
    }

    /** Photo files go last, because they cannot be rolled back. */
    private function change(DesignerProfile $profile, callable $change): void
    {
        $before = $profile->photosInUse();
        DB::transaction($change);
        array_map(Uploads::delete(...), array_diff($before, $profile->photosInUse()));
    }

    private function log(string $description, DesignerProfile $profile, ?string $note = null): void
    {
        // Filed under the account, so its history shows everything about this person.
        Activity::record($description, $profile->user, $note);
    }

    private function name(DesignerProfile $profile): string
    {
        return "{$profile->code()} ({$profile->user->name})";
    }
}
