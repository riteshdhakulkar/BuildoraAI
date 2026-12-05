<x-public-site-layout :website="$website" :title="$website->business_name.' — '.$website->city">
    @if ($isOwnerPreview)
        <div class="bg-amber-500 px-4 py-2 text-center text-xs font-semibold text-slate-950">
            Owner Draft Preview &mdash; This site is not yet publicly visible until you click Publish.
        </div>
    @endif

    <x-site.renderer :website="$website" :preview="$isOwnerPreview" />
</x-public-site-layout>
