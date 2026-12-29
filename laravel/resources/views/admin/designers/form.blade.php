@php
    $isTeam = auth()->user()->isTeam();
    $sent = old('_token') !== null; // after an error, unticked boxes must stay unticked
    $lists = [
        ['skills', 'Skills', config('vbc.designer_skills')],
        ['styles', 'Styles', config('vbc.design_styles')],
        ['jewellery_types', 'Jewellery', $categories->pluck('name', 'id')->all()],
    ];
@endphp
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $isTeam ? "Edit profile of {$profile->user->name}" : 'Edit my profile' }}</h2></x-slot>

    <div class="py-8">
        <form method="POST" action="{{ route('admin.designers.update', $profile) }}" enctype="multipart/form-data" class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @csrf @method('PUT')
            <div class="bg-white shadow-sm rounded-lg p-6 space-y-6">
                @if ($profile->isPublished())
                    <p class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">The site keeps showing the approved version until your changes are approved.</p>
                @endif

                <div x-data="{ show: @js((bool) ($sent ? old('show_name') : $profile->show_name)) }">
                    <label class="flex gap-2 text-sm"><input type="checkbox" name="show_name" value="1" x-model="show" class="mt-0.5 rounded border-gray-300"> <span>Show {{ $isTeam ? "the designer's" : 'my' }} name. Otherwise the site shows "{{ $profile->code() }}".</span></label>
                    <div x-show="show" x-cloak class="mt-3">
                        <x-input-label for="display_name" value="Name to show" />
                        <x-text-input id="display_name" name="display_name" class="mt-1 block w-full" :value="old('display_name', $profile->display_name)" maxlength="80" />
                    </div>
                    <x-input-error :messages="$errors->get('display_name')" class="mt-2" />
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <x-input-label for="specialisation" value="Speciality" />
                        <x-text-input id="specialisation" name="specialisation" class="mt-1 block w-full" :value="old('specialisation', $profile->specialisation)" maxlength="120" placeholder="e.g. Bridal necklace sets" />
                        <x-input-error :messages="$errors->get('specialisation')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="experience_years" value="Years of experience" />
                        <x-text-input id="experience_years" name="experience_years" type="number" min="0" max="70" class="mt-1 block w-full" :value="old('experience_years', $profile->experience_years)" />
                        <x-input-error :messages="$errors->get('experience_years')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="about" value="About" />
                    <textarea id="about" name="about" rows="5" maxlength="1500" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('about', $profile->about) }}</textarea>
                    <p class="mt-1 text-sm text-gray-500">Leave out phone numbers, emails and web addresses. Customers contact VBC.</p>
                    <x-input-error :messages="$errors->get('about')" class="mt-2" />
                </div>

                @foreach ($lists as [$field, $label, $options])
                    @php $chosen = array_map('strval', $sent ? (array) old($field, []) : ($profile->$field ?? [])); @endphp
                    <fieldset>
                        <legend class="text-sm font-medium text-gray-700">{{ $label }}</legend>
                        <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2">
                            @foreach ($options as $value => $name)
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $field }}[]" value="{{ $value }}" class="rounded border-gray-300" @checked(in_array((string) $value, $chosen, true))> {{ $name }}</label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get($field.'.*')" class="mt-2" />
                    </fieldset>
                @endforeach

                <div>
                    <x-input-label for="project_types" value="Kinds of work (optional)" />
                    <x-text-input id="project_types" name="project_types" class="mt-1 block w-full" :value="old('project_types', $profile->project_types)" maxlength="300" placeholder="e.g. Full bridal sets, single pieces, CAD from a sketch" />
                    <x-input-error :messages="$errors->get('project_types')" class="mt-2" />
                </div>

                <div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="price_from" value="Lowest price (₹)" />
                            <x-text-input id="price_from" name="price_from" type="number" min="0" class="mt-1 block w-full" :value="old('price_from', $profile->price_from_paise ? intdiv($profile->price_from_paise, 100) : null)" />
                        </div>
                        <div>
                            <x-input-label for="price_to" value="Highest price (₹)" />
                            <x-text-input id="price_to" name="price_to" type="number" min="0" class="mt-1 block w-full" :value="old('price_to', $profile->price_to_paise ? intdiv($profile->price_to_paise, 100) : null)" />
                        </div>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">Leave both empty to show "On enquiry".</p>
                    <x-input-error :messages="[...$errors->get('price_from'), ...$errors->get('price_to')]" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="photos" value="Portfolio photos (up to {{ App\Models\DesignerProfile::MAX_PHOTOS }})" />
                    @if ($profile->portfolio)
                        <div class="mt-2 grid grid-cols-3 sm:grid-cols-5 gap-3">
                            @foreach ($profile->portfolio as $path)
                                <label class="text-sm text-gray-700">
                                    <img src="{{ App\Support\Uploads::url($path) }}" alt="Photo {{ $loop->iteration }}" class="aspect-square w-full rounded object-cover">
                                    <span class="mt-1 flex items-center gap-2"><input type="checkbox" name="remove_photos[]" value="{{ $path }}" class="rounded border-gray-300"> Remove</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <input id="photos" name="photos[]" type="file" accept="image/*" multiple data-shrink class="mt-3 block text-sm">
                    <p class="mt-1 text-sm text-gray-500">The first photo is the cover. We store only a small copy with the VBC watermark, so keep your originals. Do not add work that is confidential or not for showing.</p>
                    <x-input-error :messages="[...$errors->get('photos'), ...collect($errors->get('photos.*'))->flatten(), ...$errors->get('preview_image')]" class="mt-2" />
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button>Save</x-primary-button>
                    <a href="{{ route('admin.designers.show', $profile) }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
