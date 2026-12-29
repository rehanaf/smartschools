@extends('portal.page')

@section('title', 'Ajukan Izin')

@php
    $input = 'mt-1.5 w-full px-4 py-3 bg-white border border-slate-300 rounded-2xl text-sm focus:outline-none focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100';
@endphp

@section('content')
    <form id="permission-form" method="post" action="{{ route('portal.izin.store') }}" enctype="multipart/form-data" class="mx-4 sm:mx-auto sm:max-w-lg mt-5 mb-6 bg-white rounded-3xl p-5 shadow-lg shadow-slate-200/70 border border-slate-100 space-y-5">
        @csrf

        <fieldset>
            <legend class="text-sm font-semibold">Jenis</legend>
            <div class="mt-1.5 grid {{ count($reasons) === 3 ? 'grid-cols-3' : 'grid-cols-2' }} gap-2">
                @foreach ($reasons as $value => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="alasan" value="{{ $value }}" required class="peer sr-only" @checked(old('alasan') === $value)>
                        <span class="block py-3 text-center text-sm font-semibold rounded-2xl border border-slate-300 text-slate-600 peer-checked:bg-indigo-600 peer-checked:border-indigo-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-300 transition">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('alasan')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </fieldset>

        <div class="grid grid-cols-1 min-[360px]:grid-cols-2 gap-3">
            <div class="min-w-0">
                <label for="tanggal" class="text-sm font-semibold">Mulai</label>
                <input id="tanggal" name="tanggal" type="date" required min="{{ $earliest }}" max="{{ $latest }}" value="{{ old('tanggal', today()->toDateString()) }}" class="{{ $input }}">
            </div>
            <div class="min-w-0">
                <label for="tanggal_selesai" class="text-sm font-semibold">Selesai</label>
                <input id="tanggal_selesai" name="tanggal_selesai" type="date" required min="{{ $earliest }}" max="{{ $latest }}" value="{{ old('tanggal_selesai', today()->toDateString()) }}" class="{{ $input }}">
            </div>
            @if ($errors->has('tanggal') || $errors->has('tanggal_selesai'))
                <p class="col-span-full text-xs font-medium text-rose-600">{{ $errors->first('tanggal') ?: $errors->first('tanggal_selesai') }}</p>
            @endif
        </div>

        <div>
            <label for="keterangan" class="text-sm font-semibold">Keterangan</label>
            <textarea id="keterangan" name="keterangan" rows="3" maxlength="150" required placeholder="Contoh: demam sejak semalam" class="{{ $input }}">{{ old('keterangan') }}</textarea>
            @error('keterangan')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="surat" class="text-sm font-semibold">Foto surat <span class="font-normal text-slate-500">(boleh dikosongkan)</span></label>
            <input id="surat" name="surat" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="mt-1.5 block w-full text-sm text-slate-600 file:mr-3 file:px-4 file:py-2.5 file:rounded-xl file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-semibold">
            <p id="surat-error" role="alert" class="mt-1.5 text-xs font-medium text-rose-600">@error('surat'){{ $message }}@enderror</p>
            <p class="mt-1 text-xs text-slate-500">Foto atau PDF, paling besar 2 MB. Hanya admin sekolah yang bisa membukanya.</p>
        </div>

        <button id="submit-button" type="submit" class="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] disabled:opacity-60 text-white text-sm font-semibold rounded-2xl transition">Kirim Pengajuan</button>
    </form>

    <script>
        (function () {
            const maxBytes = 2 * 1024 * 1024;
            const form = document.getElementById('permission-form');
            const button = document.getElementById('submit-button');
            const letter = document.getElementById('surat');
            const letterError = document.getElementById('surat-error');
            const start = document.getElementById('tanggal');
            const end = document.getElementById('tanggal_selesai');

            start.addEventListener('change', function () {
                if (end.value < start.value) {
                    end.value = start.value;
                }
            });

            // Foto kamera HP biasanya melebihi batas unggah server, jadi dikecilkan dulu.
            async function shrink(file) {
                const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
                const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(bitmap.width * scale);
                canvas.height = Math.round(bitmap.height * scale);
                const context = canvas.getContext('2d');
                context.fillStyle = '#fff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.8));
                return new File([blob], 'surat.jpg', { type: 'image/jpeg' });
            }

            letter.addEventListener('change', async function () {
                letterError.textContent = '';
                const file = letter.files[0];
                if (!file || file.size <= maxBytes) {
                    return;
                }
                button.disabled = true;
                try {
                    if (file.type.startsWith('image/')) {
                        const transfer = new DataTransfer();
                        transfer.items.add(await shrink(file));
                        letter.files = transfer.files;
                    }
                } catch (error) {
                    // Foto yang gagal dikecilkan ditolak oleh pengecekan ukuran di bawah.
                }
                if (letter.files[0].size > maxBytes) {
                    letter.value = '';
                    letterError.textContent = 'Ukuran surat paling besar 2 MB.';
                }
                button.disabled = false;
            });

            form.addEventListener('submit', function () {
                button.disabled = true;
                button.textContent = 'Mengirim…';
            });
            window.addEventListener('pageshow', function () {
                button.disabled = false;
                button.textContent = 'Kirim Pengajuan';
            });
        })();
    </script>
@endsection
