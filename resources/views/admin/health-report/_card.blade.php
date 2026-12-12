{{--
    Healthy Report Card sesuai Figma "Admin · Health Report · Pratinjau". Variabel: $report.
    Gaya ditulis langsung dan gambar disematkan supaya berkas unduhan tampil sama persis tanpa server.
--}}
@php
    $embed = function (string $path): ?string {
        $file = str_starts_with($path, 'storage/')
            ? \Illuminate\Support\Facades\Storage::disk('public')->path(\Illuminate\Support\Str::after($path, 'storage/'))
            : public_path($path);

        return is_file($file) ? 'data:'.mime_content_type($file).';base64,'.base64_encode((string) file_get_contents($file)) : null;
    };

    $cardReservation = $report->reservation;
    $cardPet = $report->pet;
    $cardPetName = $cardReservation?->nama_hewan ?? $cardPet?->name ?? 'Anabul';
    $cardPhotoPath = $report->photos()[0] ?? $cardPet?->photo_path;
    $cardPhoto = $cardPhotoPath ? $embed($cardPhotoPath) : null;
    $cardGender = ['jantan' => '♂ Male', 'betina' => '♀ Female'][strtolower((string) ($cardReservation?->jenis_kelamin ?? $cardPet?->gender))] ?? null;
    $cardNote = trim((string) $report->catatan_groomer);
    $cardFacts = [
        'Breed' => $cardReservation?->ras ?: $cardPet?->breed ?: '–',
        'Age' => str_ireplace(['tahun', 'bulan'], ['Year', 'Month'], (string) $cardReservation?->umur) ?: '–',
        'Weight' => str_replace(',', '.', (string) $report->labelBerat()) ?: '–',
    ];
@endphp
<style data-healthy-report-style>
    .hrc { position: relative; box-sizing: border-box; width: 420px; max-width: 100%; margin: 0 auto; padding: 7px 9px 0; overflow: hidden; border-radius: 10px 10px 0 0; background: #fffaf2; color: #1c1a17; font-family: 'Outfit', sans-serif; line-height: 1.4; text-align: left; }
    .hrc * { box-sizing: border-box; }
    .hrc-pattern { position: absolute; inset: 0; background-position: -100px -115px; background-size: 1000px; opacity: .1; filter: sepia(1) saturate(3) hue-rotate(-25deg); }
    .hrc-frame { position: relative; padding: 11px 41px 6px; border: solid #1c1a17; border-width: 3px 3px 2px 2px; border-radius: 6px; }
    .hrc-title { margin: 0 -40px; font-family: 'Cabinet Grotesk', 'Outfit', sans-serif; font-size: 37px; font-weight: 900; line-height: 34px; letter-spacing: -1.6px; text-align: center; white-space: nowrap; background: linear-gradient(#c2651a 15%, #eeb055 85%); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .hrc-profile { position: relative; margin-top: 11px; padding: 15px 17px 15px; border: 3px solid #000; border-radius: 24px; background: linear-gradient(#f7b733, #f5a623); box-shadow: 5px 5px 0 #2d241e; }
    .hrc-paw { position: absolute; right: 0; bottom: 0; width: 133px; height: 106px; object-fit: cover; object-position: 0 0; border-radius: 0 0 20px; }
    .hrc-top { position: relative; display: flex; gap: 16px; padding-bottom: 12px; border-bottom: 2px dashed rgb(45 36 30 / .2); }
    .hrc-photo { position: relative; width: 112px; height: 112px; flex: none; margin-top: 10px; padding: 6px; border: 3px dashed #1c1a17; border-radius: 28px; background: #fff; box-shadow: 4px 4px 0 #2d241e; }
    .hrc-photo img, .hrc-photo b { display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; border-radius: 18px; background: #fdebc6; object-fit: cover; font-size: 40px; }
    .hrc-gender { position: absolute; top: -1px; left: -16px; padding: 3px 10px; border-radius: 99px; background: #1c1a17; color: #fff; font-size: 12px; font-weight: 500; line-height: 14px; white-space: nowrap; }
    .hrc-facts { min-width: 0; flex: 1; }
    .hrc-name { margin: 2px 0 3px; overflow-wrap: anywhere; font-family: 'Bricolage Grotesque', 'Outfit', sans-serif; font-size: 30px; font-weight: 800; font-variation-settings: 'opsz' 12; line-height: 36px; letter-spacing: -.3px; }
    .hrc-fact { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; padding: 4px 0; border-bottom: 1px solid rgb(45 36 30 / .12); font-size: 12px; line-height: 20px; }
    .hrc-fact span { color: rgb(45 36 30 / .85); }
    .hrc-fact strong { font-size: 14px; font-weight: 700; text-align: right; }
    .hrc-fact:last-child { padding: 8px 0 0; border-bottom: 0; }
    .hrc-fact:last-child strong { font-size: 16px; }
    .hrc-id { position: relative; display: flex; align-items: center; justify-content: space-between; margin-top: 15px; font-size: 12px; font-weight: 600; }
    .hrc-id span { display: inline-flex; align-items: center; gap: 6px; }
    .hrc-id code { padding: 4px 11px; border: 2px solid #2d241e; border-radius: 8px; background: #fffaf2; box-shadow: 1px 2px 0 #2d241e; font-family: 'Barlow', 'Outfit', sans-serif; font-size: 13px; font-weight: 400; line-height: 19px; white-space: pre; word-spacing: 2px; }
    .hrc-list { display: grid; grid-template-columns: 1fr 151px; gap: 24px 11px; margin: 31px 0 32px; padding: 0; list-style: none; font-size: 12px; line-height: 18px; }
    .hrc-list li { display: flex; min-height: 22px; align-items: center; gap: 10px; }
    .hrc-list li[data-item="mandi_aromaterapi"] { order: 1; }
    .hrc-box { display: inline-flex; width: 20px; height: 20px; flex: none; align-items: center; justify-content: center; border: 1.5px solid #1c1a17; border-radius: 6px; }
    .hrc-box.is-done { background: #1c1a17; }
    .hrc-list .is-skipped { color: #a8a298; }
    .hrc-list .is-skipped .hrc-box { border-color: #cfcac0; }
    .hrc-note { position: relative; padding: 14px 14px 12px; border: 2px solid #1c1a17; border-radius: 16px; background: #fff3d3; box-shadow: 3px 4px 0 #1c1a17; }
    .hrc-note h3 { display: flex; align-items: center; gap: 6px; margin: 0 0 5px; color: #7a3a10; font-family: 'Archivo', 'Outfit', sans-serif; font-size: 12px; font-weight: 700; line-height: 17px; text-transform: uppercase; }
    .hrc-note h3::before { content: ''; width: 6px; height: 8px; border-radius: 99px; background: #d97706; }
    .hrc-note p { margin: 0; overflow-wrap: anywhere; white-space: pre-line; font-size: 10.25px; font-weight: 600; line-height: 19.6px; text-align: justify; }
    .hrc-pets { position: absolute; top: -31px; right: 0; display: flex; align-items: flex-end; gap: 2px; height: 30px; overflow: hidden; }
    .hrc-pets img { width: 33px; margin-bottom: -4px; }
    .hrc-pets img:last-child { width: 43px; margin-bottom: -4px; }
    .hrc-handle { margin: 13px -34px 0; font-size: 8px; line-height: 12px; }
    .hrc-brand { position: relative; height: 40px; margin: 0 -40px; overflow: hidden; font-family: 'Cabinet Grotesk', 'Outfit', sans-serif; font-size: 66px; font-weight: 900; line-height: 60px; letter-spacing: -3px; text-align: center; white-space: nowrap; background: linear-gradient(#cf8244, #e8b063); -webkit-background-clip: text; background-clip: text; color: transparent; }
    @media print { .hrc { print-color-adjust: exact; -webkit-print-color-adjust: exact; } }
</style>
<article class="hrc" data-healthy-report-card>
    <div class="hrc-pattern" style="background-image: url('{{ $embed('images/landing/report-card-pattern.png') }}')"></div>
    <div class="hrc-frame">
        <h2 class="hrc-title">HEALTHY REPORT CARD</h2>

        <div class="hrc-profile">
            <img class="hrc-paw" src="{{ $embed('images/landing/report-card-profile-decoration.svg') }}" alt="">
            <div class="hrc-top">
                <div class="hrc-photo">
                    @if ($cardPhoto)
                        <img src="{{ $cardPhoto }}" alt="Foto {{ $cardPetName }}">
                    @else
                        <b aria-hidden="true">{{ mb_strtoupper(mb_substr($cardPetName, 0, 1)) }}</b>
                    @endif
                    @if ($cardGender)
                        <span class="hrc-gender">{{ $cardGender }}</span>
                    @endif
                </div>
                <div class="hrc-facts">
                    <p class="hrc-name">{{ $cardPetName }}</p>
                    @foreach ($cardFacts as $factLabel => $factValue)
                        <div class="hrc-fact"><span>{{ $factLabel }}:</span><strong>{{ $factValue }}</strong></div>
                    @endforeach
                </div>
            </div>
            <div class="hrc-id">
                <span><img src="{{ $embed('images/landing/report-card-id.svg') }}" alt="" width="14" height="14"> {{ $cardReservation?->isPetHotel() ? 'Pet Hotel ID' : 'Grooming ID' }}</span>
                <code>{{ $report->nomorCard() }}</code>
            </div>
        </div>

        <ul class="hrc-list">
            @foreach ($report->checklistItems() as $item)
                <li data-item="{{ $item['kunci'] }}" @class(['is-skipped' => ! $item['selesai']])>
                    <span @class(['hrc-box', 'is-done' => $item['selesai']])>
                        @if ($item['selesai'])
                            <img src="{{ $embed('images/landing/report-card-check.svg') }}" alt="Dikerjakan" width="14" height="14">
                        @endif
                    </span>
                    {{ $item['label'] }}
                </li>
            @endforeach
        </ul>

        <div class="hrc-note">
            <div class="hrc-pets" aria-hidden="true">
                <img src="{{ $embed('images/landing/report-card-cat-sticker.png') }}" alt="">
                <img src="{{ $embed('images/landing/report-card-dog-sticker.png') }}" alt="">
            </div>
            <h3>{{ $cardReservation?->isPetHotel() ? 'Catatan penjaga' : 'Catatan groomer' }}</h3>
            <p>{{ $cardNote !== '' ? '"'.$cardNote.'"' : 'Catatan belum diisi.' }}</p>
        </div>

        <p class="hrc-handle">@hugo.petshop</p>
    </div>
    <div class="hrc-brand" aria-hidden="true">HUGO PETSHOP</div>
</article>
