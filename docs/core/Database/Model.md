# Model

- **Path Sumber**: `core/Database/Model.php`
- **Namespace**: `Core\Database`
- **Peran Utama**: Base Model *Active Record* yang memetakan tabel database ke objek PHP, lengkap dengan `$fillable`, *auto-timestamps*, *dirty checking*, dan penerusan query statis ke `QueryBuilder`.

---

## 1. Gambaran Umum & Konsep Sederhana

`Model` adalah jembatan antara tabel database dan kode berorientasi objek di aplikasi. Daripada menulis array atau query SQL berulang kali, setiap tabel direpresentasikan oleh satu class turunan `Model` (misalnya `User` untuk tabel `users`).

Class ini membungkus satu baris data dalam properti `$attributes`, mendukung akses properti layaknya objek biasa (`$user->name`), menjaga keamanan input lewat `$fillable` (*mass-assignment protection*), mengisi `created_at` dan `updated_at` otomatis, serta hanya mengirim kolom yang benar-benar berubah (*dirty checking*) saat melakukan `UPDATE`. Selain itu, pemanggilan method statis seperti `User::where(...)` otomatis diteruskan ke `QueryBuilder`.

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$table` | `protected` | `string` | `''` | Nama tabel database. Jika kosong, otomatis diturunkan dari nama class dalam bentuk jamak. |
| `$primaryKey` | `protected` | `string` | `'id'` | Nama kolom primary key tabel. |
| `$fillable` | `protected` | `array<int, string>` | `[]` | Daftar kolom yang diizinkan untuk *mass-assignment* melalui `fill()`. Jika kosong, semua kolom diizinkan. |
| `$timestamps` | `protected` | `bool` | `true` | Penanda apakah model otomatis mengisi kolom `created_at` dan `updated_at`. |
| `$attributes` | `protected` | `array<string, mixed>` | `[]` | Nilai kolom/atribut model saat ini. |
| `$original` | `protected` | `array<string, mixed>` | `[]` | Salinan nilai atribut asli dari database untuk keperluan *dirty checking*. |
| `$exists` | `public` | `bool` | `false` | Penanda apakah record sudah tersimpan di database (`true`) atau masih baru (`false`). |

*(Class ini mengimplementasikan `JsonSerializable` dan tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### `__construct(array $attributes = [])`
- **Visibilitas**: `public`
- **Fungsi**: Membuat instance model baru dan langsung memanggil `$this->fill($attributes)`.

### `getTable(): string`
- **Visibilitas**: `public`
- **Fungsi**: Mengembalikan nama tabel yang digunakan model.
- **Alur Logika**: Jika `$this->table` tidak kosong, langsung mengembalikannya. Jika kosong, mengambil nama pendek class lewat `ReflectionClass`, mengubahnya ke `snake_case`, lalu melakukan pluralisasi sederhana (akhiran konsonan + `y` menjadi `ies`, selain itu ditambah `s`).

### `getPrimaryKey(): string`
- **Visibilitas**: `public`
- **Fungsi**: Mengembalikan nilai properti `$this->primaryKey`.

### `query(): QueryBuilder`
- **Visibilitas**: `public static`
- **Fungsi**: Membuat instance `QueryBuilder` yang terikat dengan tabel model dan dikonfigurasi dengan `->asModel(static::class)` agar hasil query otomatis di-hidrasi menjadi objek model.

### `find(int|string $id): ?static`
- **Visibilitas**: `public static`
- **Fungsi**: Mencari satu record berdasarkan primary key melalui `static::query()->where($instance->getPrimaryKey(), '=', $id)->first()`.

### `all(): array`
- **Visibilitas**: `public static`
- **Fungsi**: Mengambil seluruh baris data tabel melalui `static::query()->get()`.

### `create(array $attributes): static`
- **Visibilitas**: `public static`
- **Fungsi**: Menginstansiasi model dengan `$attributes`, memanggil `$model->save()`, lalu mengembalikan model tersebut.

### `hydrate(array $attributes): static`
- **Visibilitas**: `public static`
- **Fungsi**: Membentuk instance model dari baris hasil query database. Mengisi `$attributes` dan `$original` sekaligus, serta menandai `$model->exists = true`.

### `fill(array $attributes): self`
- **Visibilitas**: `public`
- **Fungsi**: Mengisi `$this->attributes` hanya untuk key yang lolos pemeriksaan `$this->isFillable($key)`.

### `isFillable(string $key): bool`
- **Visibilitas**: `protected`
- **Fungsi**: Mengecek apakah sebuah key boleh diisi via *mass-assignment*. Mengembalikan `true` jika `$this->fillable` kosong, atau jika `$key` ada di dalam `$this->fillable` (`in_array($key, $this->fillable, true)`).

### `save(): bool`
- **Visibilitas**: `public`
- **Fungsi**: Menyimpan state model ke database (`INSERT` jika baru, `UPDATE` jika sudah ada).
- **Alur Logika**:
  1. Jika `!$this->exists` (**INSERT**): Jika `$this->timestamps` aktif, mengisi `created_at` dan `updated_at` dengan `date('Y-m-d H:i:s')` jika belum ada (`??=`). Menjalankan `QueryBuilder::insert()`, menyimpan `$id` ke `$this->attributes[$this->primaryKey]`, menyinkronkan `$this->original = $this->attributes`, dan mengubah `$this->exists = true`.
  2. Jika `$this->exists` (**UPDATE**): Mengambil atribut yang berubah via `$this->getDirty()`. Jika kosong, langsung mengembalikan `true`. Jika `$this->timestamps` aktif, ikut memperbarui `updated_at`. Menjalankan `QueryBuilder::where($this->primaryKey, '=', ...)->update($dirty)`, menyinkronkan `$this->original`, dan mengembalikan `$affected > 0`.

### `update(array $attributes): bool`
- **Visibilitas**: `public`
- **Fungsi**: Menjalankan `$this->fill($attributes)` lalu `$this->save()`.

### `delete(): bool`
- **Visibilitas**: `public`
- **Fungsi**: Menghapus record saat ini dari database. Jika `!$this->exists`, mengembalikan `false`. Selain itu menjalankan `QueryBuilder::where(...)->delete()`, mengubah `$this->exists = false`, dan mengembalikan `$affected > 0`.

### `getDirty(): array`
- **Visibilitas**: `public`
- **Fungsi**: Membandingkan `$this->attributes` dengan `$this->original` menggunakan `array_key_exists` dan perbandingan ketat (`!==`) untuk mengembalikan hanya atribut yang berubah atau baru ditambahkan.

### `toArray(): array`
- **Visibilitas**: `public`
- **Fungsi**: Mengembalikan seluruh isi `$this->attributes`.

### `jsonSerialize(): mixed`
- **Visibilitas**: `public`
- **Fungsi**: Implementasi `JsonSerializable` yang mengembalikan `$this->toArray()`, sehingga objek model bisa langsung dikirim ke `Response::json()`.

### Magic Methods (`__get`, `__set`, `__isset`, `__unset`, `__callStatic`)
- `__get(string $key): mixed`: Mengembalikan `$this->attributes[$key] ?? null`.
- `__set(string $key, mixed $value): void`: Mengubah atau menambah nilai `$this->attributes[$key] = $value`.
- `__isset(string $key): bool`: Mengecek `isset($this->attributes[$key])`.
- `__unset(string $key): void`: Menghapus key dari `$this->attributes`.
- `__callStatic(string $method, array $parameters): mixed`: Meneruskan pemanggilan method statis yang tidak ada di `Model` ke `static::query()->{$method}(...$parameters)`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Database\Model;

class User extends Model
{
    protected array $fillable = ['name', 'email', 'password'];
}

// Create baru (otomatis mengisi created_at & updated_at)
$user = User::create([
    'name' => 'Budi',
    'email' => 'budi@example.com',
]);

// Cari berdasarkan primary key & update (hanya kolom 'name' + 'updated_at' yang di-UPDATE)
$found = User::find($user->id);
if ($found) {
    $found->update(['name' => 'Budi Santoso']);
}

// Chaining ke QueryBuilder via __callStatic
$admins = User::where('role', 'admin')->latest()->get();
```

**Interaksi dengan Komponen Lain**:
- Menggunakan `QueryBuilder` secara langsung untuk seluruh operasi `SELECT`, `INSERT`, `UPDATE`, dan `DELETE`.
- `QueryBuilder::get()` memanggil `Model::hydrate()` ketika `modelClass` terikat.
- `Request::user()` memanfaatkan `User::find()` dan `User::where()->first()`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Konvensi Otomatis**: Nama tabel otomatis diturunkan dari nama class (`User` -> `users`, `Category` -> `categories`) jika properti `$table` dikosongkan.
- **Mass-Assignment Protection**: Properti `$fillable` membatasi kolom apa saja yang boleh diisi melalui konstruktor, `fill()`, `create()`, maupun `update()`.
- **Efisiensi Dirty Checking**: Pada saat `save()` untuk model yang sudah ada, hanya kolom yang nilainya berubah dibanding `$original` yang dikirim dalam query `UPDATE`.
- **Integrasi Seamless dengan QueryBuilder & JSON**: `__callStatic` memungkinkan sintaks ringkas seperti `User::where(...)->get()`, sementara `JsonSerializable` membuat model bisa langsung dikembalikan dari Controller sebagai JSON.
