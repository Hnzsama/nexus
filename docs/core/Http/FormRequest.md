# FormRequest

- **Path Sumber**: `core/Http/FormRequest.php`
- **Namespace**: `Core\Http`
- **Peran Utama**: Base class abstrak turunan `Request` untuk memisahkan logika otorisasi dan aturan validasi input secara deklaratif sebelum masuk ke action Controller.

---

## 1. Gambaran Umum & Konsep Sederhana

Jika validasi diletakkan langsung di dalam Controller, kode Controller bisa cepat menjadi panjang dan penuh aturan validasi. `FormRequest` menyelesaikan masalah ini dengan memindahkan aturan validasi dan pemeriksaan izin akses ke class tersendiri (pola yang mirip dengan FormRequest di Laravel).

Karena `FormRequest` mewarisi `Request`, objeknya tetap punya semua fitur `Request` (`input()`, `file()`, `user()`, dll.), ditambah kemampuan memvalidasi dirinya sendiri secara otomatis! Cukup tulis class turunan `FormRequest` sebagai parameter (*type-hint*) di method Controller, dan `Router` akan otomatis membuatkannya, memeriksa `authorize()`, menjalankan `rules()`, melempar `ValidationException` jika gagal, atau menyerahkan objek yang sudah tervalidasi ke Controller jika lolos.

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$validator` | `protected` | `?Validator` | `null` | Instance `Core\Validation\Validator` yang dibuat saat `validateResolved()` dijalankan. |
| `$validatedData` | `protected` | `array<string, mixed>` | `[]` | Menyimpan data input yang telah lolos validasi. |

*(Juga mewarisi seluruh properti milik `Core\Http\Request`. Tidak ada konstanta khusus.)*

---

## 3. Daftar Method & Penjelasan

### `authorize(): bool`
- **Visibilitas**: `public`
- **Fungsi**: Menentukan apakah pengguna berhak menjalankan request ini. Secara default mengembalikan `true` dan dapat di-override di subclass.

### `rules(): array`
- **Visibilitas**: `abstract public`
- **Fungsi**: Kontrak wajib bagi subclass untuk mengembalikan daftar aturan validasi (format `array<string, string|array<int, string>>`).

### `messages(): array`
- **Visibilitas**: `public`
- **Fungsi**: Mengembalikan pesan error kustom untuk aturan validasi (default `[]`).

### `attributes(): array`
- **Visibilitas**: `public`
- **Fungsi**: Mengembalikan label nama atribut kustom agar pesan error lebih ramah pengguna (default `[]`).

### `redirectTo(): ?string`
- **Visibilitas**: `public`
- **Fungsi**: Menentukan URL tujuan redirect saat validasi gagal. Mengembalikan `null` secara default (yang akan mengarahkan ke HTTP Referer oleh handler exception).

### `createFrom(Request $request): static`
- **Visibilitas**: `public static`
- **Fungsi**: Membuat instance subclass `FormRequest` dari objek `Request` yang sedang aktif.
- **Alur Logika**: Menginstansiasi `new static(...)` dengan menyalin `query` (`$request->query()`), `post` (`$request->post()`), `$_SERVER`, `$_COOKIE`, `$_FILES`, dan `rawBody` (`$request->rawBody()`), lalu menyalin route params lewat `$instance->setRouteParams($request->params())`.

### `validateResolved(): void`
- **Visibilitas**: `public`
- **Fungsi**: Mengeksekusi pemeriksaan otorisasi dan validasi input. Otomatis dipanggil oleh `Router` saat class `FormRequest` di-type-hint di action Controller.
- **Alur Logika**:
  1. Memanggil `$this->authorize()`. Jika `false`, melempar `RuntimeException("Aksi ini tidak diizinkan untuk akun Anda (403 Unauthorized).", 403)`.
  2. Membuat `new Validator($this->all(), $this->rules(), $this->messages(), $this->attributes())`.
  3. Jika `$this->validator->fails()` bernilai `true`, melempar `ValidationException($this->validator, $this->redirectTo())`.
  4. Menyimpan hasil `$this->validator->validated()` ke `$this->validatedData`.

### `validated(?string $key = null, mixed $default = null): mixed`
- **Visibilitas**: `public`
- **Fungsi**: Mengambil seluruh `$this->validatedData` jika `$key === null`, atau mengambil satu nilai berdasarkan `$key` dengan fallback `$default`.

### `validator(): ?Validator`
- **Visibilitas**: `public`
- **Fungsi**: Mengembalikan instance `Validator` internal (`$this->validator`) atau `null` jika belum divalidasi.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|min:3',
            'price' => 'required|numeric',
        ];
    }
}

// Di Controller (Router otomatis menjalankan createFrom() + validateResolved()):
// public function store(StoreProductRequest $request): Response
// {
//     $safeData = $request->validated();
//     ...
// }
```

**Interaksi dengan Komponen Lain**:
- Mewarisi `Core\Http\Request`.
- Dideteksi dan di-inject secara otomatis oleh `Router::resolveActionArguments()` via `is_subclass_of($className, FormRequest::class)`.
- Memanfaatkan `Core\Validation\Validator` dan melempar `Core\Validation\ValidationException` bila gagal validasi.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Controller Tetap Bersih**: Logika otorisasi (`authorize()`) dan validasi (`rules()`, `messages()`, `attributes()`) terisolasi di class khusus di `app/Requests/`.
- **Otomatis oleh Router**: Developer tidak perlu memanggil `validateResolved()` secara manual; cukup type-hint subclass `FormRequest` di parameter method controller.
- **Urutan Eksekusi**: Otorisasi dicek terlebih dahulu (kode error `403`), baru kemudian validasi input dijalankan (`ValidationException`).
