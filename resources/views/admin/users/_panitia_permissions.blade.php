<div id="panitiaPermissionsSection" class="mb-3" style="display: none;">
    <label class="form-label">Hak Akses Panitia per Kegiatan</label>
    <p class="text-secondary small mb-2">
        Pilih kegiatan yang ditugaskan kepada panitia ini beserta izin aksesnya.
    </p>
    <div class="table-responsive border rounded">
        <table class="table table-vcenter card-table table-sm mb-0">
            <thead>
                <tr>
                    <th>Ditugaskan</th>
                    <th>Nama Kegiatan</th>
                    <th class="text-center">Verifikasi Pembayaran</th>
                    <th class="text-center">Catat Kehadiran (QR)</th>
                    <th class="text-center">Ekspor Laporan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $event)
                    @php
                        $assignedEvent = isset($user) ? $user->assignedEvents->firstWhere('id', $event->id) : null;
                        $isAssigned = old("panitia_events.{$event->id}.assigned", $assignedEvent ? true : false);
                        $canVerify = old("panitia_events.{$event->id}.can_verify_payment", $assignedEvent ? $assignedEvent->pivot->can_verify_payment : true);
                        $canAttend = old("panitia_events.{$event->id}.can_manage_attendance", $assignedEvent ? $assignedEvent->pivot->can_manage_attendance : true);
                        $canExport = old("panitia_events.{$event->id}.can_export_report", $assignedEvent ? $assignedEvent->pivot->can_export_report : true);
                    @endphp
                    <tr>
                        <td>
                            <input type="checkbox" class="form-check-input event-assign-checkbox"
                                name="panitia_events[{{ $event->id }}][assigned]" value="1"
                                data-event-id="{{ $event->id }}"
                                {{ $isAssigned ? 'checked' : '' }}>
                        </td>
                        <td>
                            <strong>{{ $event->name }}</strong>
                            <div class="text-secondary small">{{ $event->date ? \Carbon\Carbon::parse($event->date)->format('d M Y') : '-' }}</div>
                        </td>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input perm-checkbox-{{ $event->id }}"
                                name="panitia_events[{{ $event->id }}][can_verify_payment]" value="1"
                                {{ $canVerify ? 'checked' : '' }}>
                        </td>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input perm-checkbox-{{ $event->id }}"
                                name="panitia_events[{{ $event->id }}][can_manage_attendance]" value="1"
                                {{ $canAttend ? 'checked' : '' }}>
                        </td>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input perm-checkbox-{{ $event->id }}"
                                name="panitia_events[{{ $event->id }}][can_export_report]" value="1"
                                {{ $canExport ? 'checked' : '' }}>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">Belum ada kegiatan yang tersedia.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
    $(document).ready(function() {
        function togglePanitiaSection() {
            const role = $('select[name="role"]').val();
            if (role === 'panitia') {
                $('#panitiaPermissionsSection').slideDown(150);
            } else {
                $('#panitiaPermissionsSection').slideUp(150);
            }
        }

        $('select[name="role"]').on('change', togglePanitiaSection);
        togglePanitiaSection();
    });
</script>
@endpush
