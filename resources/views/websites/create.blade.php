<x-app-layout>
    <x-slot:title>Create Website — Business Onboarding</x-slot:title>
    <x-slot:header>
        <span class="text-[13px] text-[#647166]">Workspace &nbsp;/</span>
        <h1 class="truncate text-[13px] font-semibold text-[#243C32]">Create New Website</h1>
    </x-slot:header>

    <div
        x-data="buildoraOnboardingForm('{{ route('dashboard') }}')"
    >
        <!-- Page Intro Banner matching Public Landing -->
        <section class="mb-7 rounded-[12px] border border-[#D8DDD1] bg-gradient-to-r from-[#FFFCF5] via-[#F6F2E8] to-[#E0E8D6] p-6 shadow-[0px_12px_32px_0px_rgba(33,56,43,0.04)] sm:p-8">
            <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[#285447]">Step 1 &middot; Business &amp; Sources</span>
            <h2 class="mt-1.5 font-serif text-[32px] font-normal leading-[1.1] tracking-[-0.02em] text-[#243C32]">
                Bring your <span class="italic text-[#A9533A]">business info</span>
            </h2>
            <p class="mt-1 text-[14px] text-[#647166]">
                Provide your verified business details, online profiles, and source files. Buildora extracts only what is true.
            </p>
        </section>

        <!-- Server Validation Summary (XHR & Classic Fallback) -->
        <div x-show="serverErrors.length > 0" x-cloak class="mb-6 rounded-[8px] border border-[#B34444]/30 bg-[#FCEEEE] p-4 text-sm text-[#B34444]">
            <p class="font-semibold">Please fix the following before continuing:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
                <template x-for="err in serverErrors" :key="err">
                    <li x-text="err"></li>
                </template>
            </ul>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-[8px] border border-[#B34444]/30 bg-[#FCEEEE] p-4 text-sm text-[#B34444]">
                <p class="font-semibold">Please fix the following before continuing:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('websites.store') }}" enctype="multipart/form-data" @submit.prevent="submitForm($event)" class="space-y-6">
            @csrf

            <!-- Section 1: Business Information -->
            <x-card title="1. Business Information" subtitle="Core details about your business. Required fields are marked with *.">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="business_name" class="block text-sm font-medium text-[#243C32]">Business Name <span class="text-[#A9533A]">*</span></label>
                        <input id="business_name" name="business_name" type="text" value="{{ old('business_name') }}" required placeholder="e.g., Harbor Dental Studio" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <p class="mt-1 text-xs text-[#647166]">Official trading name shown across your website.</p>
                        <x-input-error :messages="$errors->get('business_name')" class="mt-1" />
                    </div>

                    <div>
                        <label for="city" class="block text-sm font-medium text-[#243C32]">City <span class="text-[#A9533A]">*</span></label>
                        <input id="city" name="city" type="text" value="{{ old('city') }}" required placeholder="e.g., Austin, TX" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <p class="mt-1 text-xs text-[#647166]">Primary city or service location.</p>
                        <x-input-error :messages="$errors->get('city')" class="mt-1" />
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-[#243C32]">Business Category <span class="text-[#A9533A]">*</span></label>
                        <select id="category" name="category" required class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] focus:border-[#285447] focus:ring-[#285447]">
                            <option value="">Select a category...</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category')" class="mt-1" />
                    </div>

                    <div>
                        <label for="tagline" class="block text-sm font-medium text-[#243C32]">Tagline <span class="text-xs font-normal text-[#647166]">(optional)</span></label>
                        <input id="tagline" name="tagline" type="text" value="{{ old('tagline') }}" placeholder="Short slogan you already use" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <x-input-error :messages="$errors->get('tagline')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="block text-sm font-medium text-[#243C32]">Business Description <span class="text-xs font-normal text-[#647166]">(optional)</span></label>
                        <textarea id="description" name="description" rows="3" placeholder="Briefly describe what your business does, specialties, or years in operation..." class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">{{ old('description') }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-medium text-[#243C32]">Business Address <span class="text-xs font-normal text-[#647166]">(optional)</span></label>
                        <input id="address" name="address" type="text" value="{{ old('address') }}" placeholder="e.g., 420 Congress Ave, Suite 210, Austin, TX 78701" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <x-input-error :messages="$errors->get('address')" class="mt-1" />
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-[#243C32]">Phone Number <span class="text-xs font-normal text-[#647166]">(optional)</span></label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="e.g., +1 (512) 555-0148" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-[#243C32]">Business Email <span class="text-xs font-normal text-[#647166]">(optional)</span></label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="e.g., hello@yourbusiness.com" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                </div>
            </x-card>

            <!-- Section 2: Online Presence -->
            <x-card title="2. Online Presence" subtitle="Add any combination of links you already have. Leave blank any you don't use.">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="instagram_url" class="block text-sm font-medium text-[#243C32]">Instagram URL</label>
                        <input id="instagram_url" name="instagram_url" type="text" inputmode="url" value="{{ old('instagram_url') }}" placeholder="https://instagram.com/yourbusiness" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <x-input-error :messages="$errors->get('instagram_url')" class="mt-1" />
                    </div>

                    <div>
                        <label for="facebook_url" class="block text-sm font-medium text-[#243C32]">Facebook URL</label>
                        <input id="facebook_url" name="facebook_url" type="text" inputmode="url" value="{{ old('facebook_url') }}" placeholder="https://facebook.com/yourbusiness" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <x-input-error :messages="$errors->get('facebook_url')" class="mt-1" />
                    </div>

                    <div>
                        <label for="linkedin_url" class="block text-sm font-medium text-[#243C32]">LinkedIn URL</label>
                        <input id="linkedin_url" name="linkedin_url" type="text" inputmode="url" value="{{ old('linkedin_url') }}" placeholder="https://linkedin.com/company/yourbusiness" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <x-input-error :messages="$errors->get('linkedin_url')" class="mt-1" />
                    </div>

                    <div>
                        <label for="official_website_url" class="block text-sm font-medium text-[#243C32]">Official Website URL</label>
                        <input id="official_website_url" name="official_website_url" type="text" inputmode="url" value="{{ old('official_website_url') }}" placeholder="https://yourbusiness.com" class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <x-input-error :messages="$errors->get('official_website_url')" class="mt-1" />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-2">
                        <label for="google_business_url" class="block text-sm font-medium text-[#243C32]">Google Business Listing URL</label>
                        <input id="google_business_url" name="google_business_url" type="text" inputmode="url" value="{{ old('google_business_url') }}" placeholder="https://maps.google.com/?cid=..." class="mt-1.5 w-full rounded-[6px] border-[#D8DDD1] bg-white text-sm text-[#243C32] placeholder:text-[#647166]/60 focus:border-[#285447] focus:ring-[#285447]">
                        <x-input-error :messages="$errors->get('google_business_url')" class="mt-1" />
                    </div>
                </div>
            </x-card>

            <!-- Section 3: File Uploads -->
            <x-card title="3. Business Documents, Price Lists & Photos" subtitle="Drag and drop multiple files. Uploaded documents are stored privately for your account only.">
                <div class="grid gap-6 lg:grid-cols-3">
                    <div>
                        <x-file-dropzone
                            name="documents[]"
                            label="Business Documents (PDF, TXT, DOCX)"
                            hint="PDF, TXT, DOCX up to 10 MB each"
                            accept=".pdf,.txt,.docx"
                            :allowedExtensions="['pdf', 'txt', 'docx', 'csv', 'md', 'json']"
                            :maxMb="10"
                        />
                        <x-input-error :messages="$errors->get('documents.*')" class="mt-1" />
                    </div>

                    <div>
                        <x-file-dropzone
                            name="price_lists[]"
                            label="Price Lists & Service Menus"
                            hint="PDF, TXT, DOCX, CSV up to 10 MB each"
                            accept=".pdf,.txt,.docx,.csv"
                            :allowedExtensions="['pdf', 'txt', 'docx', 'csv', 'md', 'json']"
                            :maxMb="10"
                        />
                        <x-input-error :messages="$errors->get('price_lists.*')" class="mt-1" />
                    </div>

                    <div>
                        <x-file-dropzone
                            name="photos[]"
                            label="Business Photos"
                            hint="JPG, JPEG, PNG, WEBP up to 5 MB each"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            :allowedExtensions="['jpg', 'jpeg', 'png', 'webp']"
                            :maxMb="5"
                        />
                        <x-input-error :messages="$errors->get('photos.*')" class="mt-1" />
                    </div>
                </div>
            </x-card>

            <!-- Upload Progress Bar -->
            <div x-show="submitting" x-cloak class="card-surface p-5">
                <div class="flex items-center justify-between text-xs font-semibold text-[#243C32]">
                    <span x-text="uploadProgress < 100 ? 'Uploading files securely...' : 'Inspecting uploaded sources & extracting facts...'"></span>
                    <span class="font-mono text-[#285447]" x-text="uploadProgress + '%'"></span>
                </div>
                <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-[#E0E8D6]">
                    <div class="h-full rounded-full bg-[#285447] transition-all duration-150" :style="'width: ' + uploadProgress + '%'"></div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 rounded-[10px] border border-[#D8DDD1] bg-[#E0E8D6]/80 p-5">
                <p class="text-xs leading-relaxed text-[#243C32]">
                    <strong class="font-semibold text-[#285447]">Golden Rule:</strong> Buildora AI will only extract facts present in your sources. Missing or conflicting details will be flagged for your confirmation.
                </p>
                <button type="submit" :disabled="submitting" class="btn-gradient shrink-0 px-6 py-3">
                    <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Processing Onboarding...' : 'Save & Inspect Sources'"></span>
                </button>
            </div>
        </form>
    </div>

    <script>
        function buildoraOnboardingForm(dashboardUrl) {
            return {
                submitting: false,
                uploadProgress: 0,
                serverErrors: [],
                parseJsonSafe(rawText) {
                    if (!rawText || typeof rawText !== 'string') {
                        return null;
                    }
                    try {
                        return JSON.parse(rawText);
                    } catch (e) {
                        const firstBrace = rawText.indexOf('{');
                        const lastBrace = rawText.lastIndexOf('}');
                        if (firstBrace !== -1 && lastBrace > firstBrace) {
                            try {
                                return JSON.parse(rawText.slice(firstBrace, lastBrace + 1));
                            } catch (innerError) {}
                        }
                        return null;
                    }
                },
                submitForm(event) {
                    const form = event.target;
                    this.submitting = true;
                    this.uploadProgress = 0;
                    this.serverErrors = [];

                    const formData = new FormData(form);
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', form.action, true);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                    xhr.upload.onprogress = (e) => {
                        if (e.lengthComputable) {
                            this.uploadProgress = Math.round((e.loaded / e.total) * 100);
                        }
                    };

                    xhr.onload = () => {
                        const payload = this.parseJsonSafe(xhr.responseText);

                        if (xhr.status >= 200 && xhr.status < 300) {
                            if (payload && payload.redirect) {
                                window.location.assign(payload.redirect);
                                return;
                            }
                            window.location.assign(dashboardUrl);
                            return;
                        }

                        this.submitting = false;
                        this.uploadProgress = 0;

                        if (xhr.status === 413) {
                            this.serverErrors = ['Uploaded files exceed the server upload limit. Please upload smaller files or fewer files at once.'];
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            return;
                        }

                        if (xhr.status === 419) {
                            this.serverErrors = ['Your session has expired. Please reload the page and try again.'];
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            return;
                        }

                        if (xhr.status === 422 && payload) {
                            const msgs = [];
                            if (payload.errors && typeof payload.errors === 'object') {
                                Object.values(payload.errors).forEach((entry) => {
                                    if (Array.isArray(entry)) {
                                        entry.forEach((m) => msgs.push(m));
                                    } else if (typeof entry === 'string') {
                                        msgs.push(entry);
                                    }
                                });
                            }
                            if (msgs.length === 0 && payload.message) {
                                msgs.push(payload.message);
                            }
                            if (msgs.length > 0) {
                                this.serverErrors = msgs;
                                window.scrollTo({ top: 0, behavior: 'smooth' });
                                return;
                            }
                        }

                        if (payload && payload.message) {
                            this.serverErrors = [payload.message];
                        } else {
                            this.serverErrors = ['Unable to save your business (HTTP ' + xhr.status + '). Please check your inputs and uploaded file sizes.'];
                        }
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    };

                    xhr.onerror = () => {
                        this.submitting = false;
                        this.uploadProgress = 0;
                        this.serverErrors = ['Network error occurred during upload. Please try again.'];
                    };

                    xhr.send(formData);
                }
            };
        }
    </script>
</x-app-layout>
