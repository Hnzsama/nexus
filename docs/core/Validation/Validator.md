# `Core\Validation\Validator`

- **Path Sumber**: `core/Validation/Validator.php`
- **Namespace / Jenis**: `Core\Validation` / Class (`Core\Validation\Validator`)
- **Peran Utama**: Engine validasi input data native untuk Nexus MVC yang mendukung beragam aturan bawaan (termasuk validasi database `unique` dan `exists`), pesan error kustom, label atribut ramah pengguna, serta ekstraksi data tervalidasi.

---

## 1. Gambaran Umum & Konsep Sederhana

`Core\Validation\Validator` bertindak seperti "pemeriksa kelengkapan formulir". Developer cukup mendefinisikan aturan dalam format ringkas seperti `'email' => 'required|email|unique:users,email'` atau dalam bentuk array, lalu `Validator` langsung mengecek seluruh field saat objek dibuat.

Jika ada aturan yang dilanggar, pesan error berbahasa Indonesia otomatis disusun dengan nama label yang rapi (misal `email_address` menjadi `Email Address`) dan dapat dikustomisasi per field maupun per rule. Jika semua lolos, method `validated()` mengembalikan hanya data yang sudah tervalidasi.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Properti | Visibilitas & Tipe | Fungsi |
| :--- | :--- | :--- |
| `$data` | `protected array<string, mixed>` | Data input mentah yang divalidasi. |
| `$rules` | `protected array<string, array<int, string>>` | Aturan validasi yang sudah dinormalisasi menjadi array per field. |
| `$errors` | `protected array<string, array<int, string>>` | Kumpulan pesan error per field. |
| `$validatedData` | `protected array<string, mixed>` | Kumpulan nilai field yang lolos semua aturan validasi. |
| `$customMessages` | `protected array<string, string>` | Pesan error kustom (`'field.rule'` atau `'rule'`). |
| `$customAttributes` | `protected array<string, string>` | Alias nama label atribut kustom per field. |
| `$defaultMessages` | `protected array<string, string>` | Template pesan error default berbahasa Indonesia (termasuk `min.numeric` dan `max.numeric`). |

### Daftar Aturan Validasi yang Didukung (`validateRule`)
`required`, `nullable`, `email`, `min`, `max`, `numeric`, `integer`, `string`, `alpha`, `alpha_num` (`alphanumeric`), `confirmed`, `same`, `different`, `in`, `not_in`, `unique`, `exists`, `url`, `regex`.

---

## 3. Method / Fungsi Utama

### Inisialisasi & Factory
- `__construct(array $data, array $rules, array $customMessages = [], array $customAttributes = [])`: Menyimpan data/opsi, menormalisasi aturan lewat `setRules()`, dan langsung menjalankan `validate()`.
- `public static function make(...): static`: Factory method statis untuk membuat instance `Validator` secara chainable.

### Proses Evaluasi Aturan (Internal)
- `protected function setRules(array $rules): void`: Memecah string aturan berbasis pemisah `'|'` menjadi array atau mengonversi ke `(array)`.
- `protected function validate(): void`: Mengiterasi setiap field:
  - Jika memiliki aturan `'nullable'` dan nilainya kosong (`null`, `''`, atau array kosong), mencatat `$this->validatedData[$field] = null` dan melewati aturan lain.
  - Mengevaluasi tiap rule dengan `parseRule()` (`name:param1,param2`) dan `validateRule()`.
  - Jika seluruh rule field lolos, memasukkan nilainya ke `$this->validatedData[$field]`.
- `protected function validateRule(...)`:
  - Jika rule bukan `'required'` dan nilai kosong, otomatis mengembalikan `true` (memungkinkan rule opsional tanpa `nullable`).
  - Mengevaluasi kecocokan tipe/format menggunakan `match ($rule)`.
- Helper aturan spesifik:
  - `validateMin()` & `validateMax()`: Membandingkan nilai numerik jika ada rule `numeric`/`integer`, jumlah elemen jika array, atau panjang karakter UTF-8 (`mb_strlen`) jika string.
  - `validateConfirmed()`: Membandingkan `$value` dengan nilai field `{$field}_confirmation`.
  - `validateSame()` & `validateDifferent()`: Membandingkan kesamaan/perbedaan nilai dengan field lain.
  - `validateUnique(mixed $value, array $params)`: Menjalankan `SELECT COUNT(*) FROM {$table} WHERE {$column} = ?` (dengan opsi `AND {$idColumn} != ?` untuk `unique:table,column,ignore_id,id_column`) via `Core\Database\Connection::getPdo()`. Jika query error (misal tabel belum ada), mengembalikan `true` agar tidak memblokir.
  - `validateExists(mixed $value, array $params)`: Memeriksa keberadaan data di database (`SELECT COUNT(*) ... > 0`) via `Connection::getPdo()`; mengembalikan `false` jika exception.

### Pembentukan Pesan & Akses Hasil
- `protected function addError(string $field, string $rule, array $params): void`: Memilih pesan dari `$customMessages["{$field}.{$rule}"]`, `$customMessages[$rule]`, atau `$defaultMessages` (termasuk varian `.numeric` untuk `min`/`max` saat ada rule `numeric`), lalu mengganti placeholder `:attribute`, `:min`, `:max`, dan `:other`.
- `protected function getAttributeName(string $field): string`: Mengambil `$customAttributes[$field]` atau memformat nama field (`'email_address'` -> `'Email Address'`).
- `public function fails(): bool` / `public function passes(): bool`: Mengecek apakah terdapat error validasi.
- `public function errors(): array`: Mengembalikan seluruh array error per field.
- `public function first(?string $field = null): ?string`: Mengambil pesan error pertama untuk field tertentu atau pesan error pertama secara global.
- `public function validated(): array`: Mengembalikan `$this->validatedData`.

---

## 4. Alur Penggunaan & Interaksi

1. Controller atau `FormRequest` memanggil `Validator::make($data, $rules, $messages, $attributes)`.
2. Untuk aturan `unique` dan `exists`, `Validator` berinteraksi langsung dengan `Core\Database\Connection::getPdo()`.
3. Jika `$validator->fails()`, pemanggil dapat melempar `new ValidationException($validator)` atau membaca `$validator->errors()`.
4. Jika `$validator->passes()`, pemanggil mengambil data aman lewat `$validator->validated()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Kontekstual untuk `min` & `max`**: Otomatis membedakan validasi nilai angka (bila ada rule `numeric`/`integer`), jumlah item array, dan panjang string multi-byte (`mb_strlen`).
- **Terintegrasi Database Langsung**: Mendukung validasi `unique` (termasuk `ignore_id` untuk skenario update) dan `exists` memakai prepared statement PDO.
- **Ekstraksi Data Bersih (`validated()`)**: Hanya field yang dideklarasikan di `$rules` dan lolos validasi yang dikembalikan, mencegah mass-assignment dari field liar di request.
