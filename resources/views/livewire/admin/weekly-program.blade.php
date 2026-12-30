<div class="max-w-7xl space-y-6">
    <p class="max-w-3xl text-sm text-muted">{{ __('catalog.weekly.intro') }}</p>

    <div class="flex flex-wrap items-end gap-4">
        <div>
            <label for="wp-location" class="field-label">{{ __('crm.fields.location') }}</label>
            <select id="wp-location" wire:model.live="locationId" class="input">
                @foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name() }}</option>@endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="button" class="btn-secondary" wire:click="shiftWeek(-1)" aria-label="{{ __('catalog.weekly.previous') }}">‹</button>
            <div>
                <label for="wp-week" class="field-label">{{ __('catalog.weekly.week_of') }}</label>
                <input id="wp-week" type="date" wire:model.live="week" class="input">
            </div>
            <button type="button" class="btn-secondary" wire:click="shiftWeek(1)" aria-label="{{ __('catalog.weekly.next') }}">›</button>
        </div>
        <p class="pb-2 text-base font-semibold text-heading">{{ $monday->format('d.m') }} – {{ $monday->addDays(6)->format('d.m.Y') }}</p>
        @if ($location)
            <p class="pb-2 text-sm text-muted">{{ __('catalog.weekly.step', ['minutes' => $location->slot_minutes ?: config('optica.booking.default_slot_minutes')]) }}</p>
        @endif
    </div>

    @if ($rows->isEmpty())
        <p class="panel p-6 text-muted">{{ __('catalog.weekly.no_doctors') }}</p>
    @else
        <form wire:submit="save" data-preserve class="space-y-4">
            <div class="panel overflow-x-auto">
                <table class="table-base min-w-[84rem]">
                    <thead>
                    <tr>
                        <th scope="col">{{ __('crm.fields.specialist') }}</th>
                        @foreach ($days as $d)
                            <th scope="col" class="min-w-[11rem]">{{ __('crm.weekdays.'.$d['n']) }} <span class="block text-xs font-normal text-muted">{{ $d['date']->format('d.m') }}</span></th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($rows as $ls)
                        @php($sid = $ls->specialist_id)
                        <tr wire:key="wp-{{ $sid }}">
                            <th scope="row" class="whitespace-nowrap text-left font-medium text-heading">
                                {{ $ls->specialist->display_name }}
                                @if (in_array($sid, $weeklyIds, true))<span class="ml-1 rounded-full bg-sun/40 px-2 py-0.5 text-xs font-normal">{{ __('catalog.weekly.special') }}</span>@endif
                            </th>
                            @foreach ($days as $d)
                                <td class="align-top">
                                    <label class="sr-only" for="wp-{{ $sid }}-{{ $d['n'] }}">{{ $ls->specialist->display_name }}, {{ __('crm.weekdays.'.$d['n']) }}</label>
                                    <input id="wp-{{ $sid }}-{{ $d['n'] }}" type="text" wire:model="grid.{{ $sid }}.{{ $d['n'] }}" class="input min-w-[10rem] px-2 text-sm" placeholder="—" autocomplete="off" inputmode="text">
                                    @error("grid.$sid.{$d['n']}")<p class="field-error">{{ $message }}</p>@enderror
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-muted">{{ __('catalog.weekly.format_hint') }}</p>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">{{ __('catalog.weekly.save') }}</button>
                <button type="button" class="btn-secondary" wire:click="copyPreviousWeek">{{ __('catalog.weekly.copy_previous') }}</button>
                <button type="button" class="btn-secondary" wire:click="loadGrid">{{ __('catalog.weekly.discard') }}</button>
                @if ($weeklyIds)
                    <button type="button" class="btn-link text-bad" wire:click="resetWeek" wire:confirm="{{ __('catalog.weekly.reset_confirm') }}">{{ __('catalog.weekly.reset') }}</button>
                @endif
            </div>
        </form>
    @endif
</div>
