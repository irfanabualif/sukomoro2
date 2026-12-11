<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mengolah gambar unggahan dengan GD sebelum disimpan:
 * dibaca ulang piksel demi piksel (metadata EXIF/GPS terbuang, berkas palsu tertolak),
 * diputar sesuai orientasi kamera, dipotong ke rasio tertentu bila diminta,
 * diperkecil tanpa pernah diperbesar, lalu disimpan sebagai WebP/PNG di disk public.
 */
class ImageStore
{
    public const MAX_KB = 10240;

    /** Batas piksel agar memori hosting bersama tidak habis (±36 MP, cukup untuk foto HP). */
    private const MAX_PIXELS = 36_000_000;

    /** @return array<int, string> */
    public static function rules(): array
    {
        return ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::maxKilobytes()];
    }

    /** Batas efektif: yang terkecil dari aturan aplikasi dan setelan PHP server. */
    public static function maxKilobytes(): int
    {
        $toKb = function (string|false $value): int {
            $value = trim((string) $value);
            if ($value === '' || $value === '0' || $value === '-1') {
                return PHP_INT_MAX;
            }
            $number = (float) $value;

            return (int) match (strtolower(substr($value, -1))) {
                'g' => $number * 1024 * 1024,
                'm' => $number * 1024,
                'k' => $number,
                default => $number / 1024,
            };
        };

        return max(512, min(self::MAX_KB, $toKb(ini_get('upload_max_filesize')), $toKb(ini_get('post_max_size'))));
    }

    public static function maxLabel(): string
    {
        $kb = self::maxKilobytes();

        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1, ',', ''), '0'), ',').' MB' : $kb.' KB';
    }

    /**
     * @param  float|null  $ratio  lebar/tinggi hasil potong (misal 0.8 untuk 4:5), null = tanpa potong
     * @param  float  $focusY  posisi vertikal potongan, 0 = atas, 0.5 = tengah (wajah biasanya di sepertiga atas)
     */
    public function store(UploadedFile $file, string $dir, int $maxWidth, int $maxHeight, ?float $ratio = null, float $focusY = 0.3, string $format = 'webp'): string
    {
        $image = $this->open($file);
        if ($ratio) {
            $image = $this->crop($image, $ratio, $focusY);
        }
        $image = $this->fit($image, $maxWidth, $maxHeight);

        return $this->save($image, $dir, $format);
    }

    /**
     * Menyimpan gambar dari data mentah (misalnya foto yang diunduh dari Instagram).
     * Mengembalikan null bila data bukan gambar yang aman dibaca.
     */
    public function storeBinary(string $bytes, string $dir, int $maxWidth, int $maxHeight): ?string
    {
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }
        @ini_set('memory_limit', '512M');
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            return null;
        }
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        return $this->save($this->fit($image, $maxWidth, $maxHeight), $dir);
    }

    /** Seperti store(), tetapi juga mengembalikan ukuran hasil: [path, lebar, tinggi]. */
    public function storeMeasured(UploadedFile $file, string $dir, int $maxWidth, int $maxHeight): array
    {
        $image = $this->fit($this->open($file), $maxWidth, $maxHeight);

        return [$this->save($image, $dir), imagesx($image), imagesy($image)];
    }

    /** Membuka gambar sekali untuk diolah menjadi beberapa ukuran (dipakai untuk logo). */
    public function open(UploadedFile $file): GdImage
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages([$this->field($file) => 'Berkas ini bukan gambar JPG, PNG, atau WebP yang valid.']);
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages([$this->field($file) => 'Resolusi gambar terlalu besar. Perkecil dulu hingga di bawah 6000 × 6000 piksel.']);
        }

        @ini_set('memory_limit', '512M');
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image) {
            throw ValidationException::withMessages([$this->field($file) => 'Gambar tidak bisa dibaca. Coba simpan ulang sebagai JPG atau PNG.']);
        }
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $info[2] === IMAGETYPE_JPEG ? $this->orient($image, $file) : $image;
    }

    public function crop(GdImage $image, float $ratio, float $focusY = 0.3): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        if (abs($w / $h - $ratio) < 0.01) {
            return $image;
        }
        if ($w / $h > $ratio) {
            $cw = (int) round($h * $ratio);
            $rect = ['x' => intdiv($w - $cw, 2), 'y' => 0, 'width' => $cw, 'height' => $h];
        } else {
            $ch = (int) round($w / $ratio);
            $rect = ['x' => 0, 'y' => (int) round(($h - $ch) * $focusY), 'width' => $w, 'height' => $ch];
        }

        return imagecrop($image, $rect) ?: $image;
    }

    public function fit(GdImage $image, int $maxWidth, int $maxHeight): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $maxWidth / $w, $maxHeight / $h);
        if ($scale >= 1) {
            return $image;
        }

        return $this->resample($image, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
    }

    /** Menaruh gambar di tengah kanvas persegi, opsional dengan latar warna (untuk ikon aplikasi). */
    public function square(GdImage $image, int $size, float $padding = 0.08, ?string $background = null): GdImage
    {
        $canvas = $this->canvas($size, $size, $background);
        $inner = (int) round($size * (1 - 2 * $padding));
        $scale = min($inner / imagesx($image), $inner / imagesy($image));
        $w = max(1, (int) round(imagesx($image) * $scale));
        $h = max(1, (int) round(imagesy($image) * $scale));
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $image, intdiv($size - $w, 2), intdiv($size - $h, 2), 0, 0, $w, $h, imagesx($image), imagesy($image));
        imagealphablending($canvas, false);

        return $canvas;
    }

    public function save(GdImage $image, string $dir, string $format = 'webp'): string
    {
        $path = trim($dir, '/').'/'.Str::lower(Str::ulid()).'.'.$format;
        ob_start();
        $format === 'png' ? imagepng($image, null, 7) : imagewebp($image, null, 82);
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }

    /** Menghapus berkas unggahan. Berkas bawaan (images/...) dan URL luar tidak pernah disentuh. */
    public function delete(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'images/') && ! preg_match('#^https?://#', $path) && ! str_contains($path, '..')) {
            Storage::disk('public')->delete($path);
        }
    }

    private function resample(GdImage $image, int $w, int $h): GdImage
    {
        $dst = $this->canvas($w, $h);
        imagecopyresampled($dst, $image, 0, 0, 0, 0, $w, $h, imagesx($image), imagesy($image));

        return $dst;
    }

    private function canvas(int $w, int $h, ?string $background = null): GdImage
    {
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        if ($background) {
            [$r, $g, $b] = sscanf($background, '#%02x%02x%02x');
            imagefill($img, 0, 0, imagecolorallocate($img, $r, $g, $b));
        } else {
            imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        }

        return $img;
    }

    private function orient(GdImage $image, UploadedFile $file): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($file->getRealPath()) : false;
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }

    private function field(UploadedFile $file): string
    {
        foreach (request()->allFiles() as $key => $value) {
            if ($value === $file) {
                return $key;
            }
        }

        return 'photo';
    }
}
