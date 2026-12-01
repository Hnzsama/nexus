# QueryBuilder

- **Path Sumber**: `core/Database/QueryBuilder.php`
- **Namespace**: `Core\Database`
- **Peran Utama**: Fluent Query Builder berbasis PDO Prepared Statements untuk menyusun dan mengeksekusi query `SELECT`, `INSERT`, `UPDATE`, dan `DELETE` secara aman.

---

## 1. Gambaran Umum & Konsep Sederhana

`QueryBuilder` memungkinkan developer menyusun query SQL secara bertahap menggunakan pemanggilan method berantai (*method chaining*), seperti `QueryBuilder::table('users')->where('status', 'active')->orderBy('name')->get()`.

Keunggulan utamanya adalah keamanan bawaan terhadap *SQL Injection*: semua nilai input pada klausa `WHERE`, `INSERT`, dan `UPDATE` dipisahkan menjadi placeholder `?` dan dikirim sebagai *parameter bindings* ke `PDOStatement::execute()`. Selain mengembalikan array asosiatif biasa, `QueryBuilder` juga bisa diikat ke class `Model` tertentu (`asModel()`) sehingga hasil `get()` dan `first()` otomatis berubah menjadi instance objek model.

---

## 2. Properti & Konstanta Utama

| Nama | Visibilitas & Sifat | Tipe | Nilai Default | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `$pdo` | `protected` | `PDO` | Diambil dari `Connection::getPdo()` jika `null` | Koneksi PDO yang dipakai untuk *prepare* dan eksekusi query. |
| `$table` | `protected` | `string` | `''` | Nama tabel target query. |
| `$columns` | `protected` | `array` | `['*']` | Daftar kolom yang dipilih pada query `SELECT`. |
| `$wheres` | `protected` | `array` | `[]` | Daftar kondisi `WHERE` (tipe `basic`, `in`, `null`, atau `raw`). |
| `$joins` | `protected` | `array` | `[]` | Daftar konfigurasi `INNER JOIN` dan `LEFT JOIN`. |
| `$orders` | `protected` | `array` | `[]` | Daftar klausa pengurutan `ORDER BY`. |
| `$limit` | `protected` | `?int` | `null` | Batas jumlah baris (`LIMIT`). |
| `$offset` | `protected` | `?int` | `null` | Jumlah baris awal yang dilewati (`OFFSET`). |
| `$bindings` | `protected` | `array` | `[]` | Nilai-nilai parameter yang diikat ke placeholder `?`. |
| `$modelClass` | `protected` | `?string` | `null` | Nama class `Model` untuk proses hidrasi hasil `get()`. |

*(Class ini tidak mendefinisikan konstanta.)*

---

## 3. Daftar Method & Penjelasan

### Inisialisasi & Konfigurasi Tabel/Kolom
- **`__construct(string $table = '', ?PDO $pdo = null)`**: Mengatur `$this->table` dan `$this->pdo` (fallback ke `Connection::getPdo()`).
- **`table(string $table, ?PDO $pdo = null): self`** (`public static`): Static factory untuk memulai query baru pada tabel tertentu.
- **`from(string $table): self`**: Mengubah/menentukan nama tabel target.
- **`select(string|array $columns = ['*']): self`**: Menentukan kolom yang dipilih. Mendukung array maupun variadic string via `func_get_args()`.
- **`asModel(?string $modelClass): self`**: Mengikat nama class `Model` untuk hidrasi hasil query.

### Kondisi `WHERE`
- **`where(string $column, mixed $operator = null, mixed $value = null, string $boolean = 'AND'): self`**: Menambahkan kondisi `WHERE` bertipe `basic`. Jika dipanggil dengan 2 argumen (`func_num_args() === 2`), operator otomatis menjadi `'='`. Nilai dimasukkan ke `$this->bindings`.
- **`orWhere(string $column, mixed $operator = null, mixed $value = null): self`**: Shortcut `where()` dengan `$boolean = 'OR'` (juga mendukung 2 atau 3 argumen).
- **`whereIn(string $column, array $values, string $boolean = 'AND'): self`**: Menambahkan kondisi `WHERE column IN (...)`. Jika `$values` kosong, menambahkan kondisi raw `'0 = 1'` agar aman.
- **`whereNotIn(string $column, array $values, string $boolean = 'AND'): self`**: Menambahkan kondisi `WHERE column NOT IN (...)` dan menyimpan `$values` ke `$this->bindings`.
- **`whereNull(string $column, string $boolean = 'AND'): self`**: Menambahkan kondisi `WHERE column IS NULL`.
- **`whereNotNull(string $column, string $boolean = 'AND'): self`**: Menambahkan kondisi `WHERE column IS NOT NULL`.

### `JOIN`, Pengurutan & Paginasi
- **`join(string $table, string $first, string $operator, string $second): self`**: Menambahkan `INNER JOIN`.
- **`leftJoin(string $table, string $first, string $operator, string $second): self`**: Menambahkan `LEFT JOIN`.
- **`orderBy(string $column, string $direction = 'ASC'): self`**: Menambahkan klausa `ORDER BY`; arah dinormalisasi menjadi `'DESC'` atau `'ASC'`.
- **`latest(string $column = 'created_at'): self`**: Shortcut untuk `orderBy($column, 'DESC')`.
- **`oldest(string $column = 'created_at'): self`**: Shortcut untuk `orderBy($column, 'ASC')`.
- **`limit(int $limit): self`**: Mengatur nilai `LIMIT`.
- **`offset(int $offset): self`**: Mengatur nilai `OFFSET`.

### Inspeksi & Eksekusi Read (`SELECT`)
- **`toSql(): string`**: Menyusun string SQL `SELECT` lengkap secara berurutan: `SELECT ... FROM ...`, `JOIN`, `WHERE` (menangani `basic`, `in`, `null`, `raw`), `ORDER BY`, `LIMIT`, dan `OFFSET`.
- **`getBindings(): array`**: Mengembalikan daftar `$this->bindings`.
- **`get(): array`**: Mengeksekusi `toSql()` dengan `$this->bindings` lewat `executeStatement()`, memanggil `fetchAll()`. Jika `$this->modelClass` diset dan class ada, memetakan setiap baris melalui `$class::hydrate($row)`.
- **`first(): mixed`**: Mengatur `$this->limit(1)`, memanggil `$this->get()`, dan mengembalikan elemen indeks `[0]` atau `null`.
- **`find(int|string $id, string $primaryKey = 'id'): mixed`**: Shortcut untuk `$this->where($primaryKey, '=', $id)->first()`.
- **`count(string $column = '*'): int`**: Mengubah `$this->columns` menjadi `["COUNT({$column}) as aggregate"]`, mengeksekusi query, dan mengembalikan nilai integer `aggregate`.
- **`exists(): bool`**: Mengembalikan `$this->count() > 0`.

### Eksekusi Write (`INSERT`, `UPDATE`, `DELETE`) & Helper Internal
- **`insert(array $values): int|string`**: Melempar `RuntimeException` jika `$values` kosong. Menyusun `INSERT INTO table (cols) VALUES (?, ...)`, mengeksekusi statement, lalu mengembalikan `$this->pdo->lastInsertId()`.
- **`update(array $values): int`**: Mengembalikan `0` jika `$values` kosong. Menyusun `UPDATE table SET col = ?`, menambahkan kondisi `WHERE` bertipe `basic` jika ada, menggabungkan `$updateBindings` dengan `$this->bindings`, dan mengembalikan `$stmt->rowCount()`.
- **`delete(): int`**: Menyusun `DELETE FROM table`, menambahkan kondisi `WHERE` bertipe `basic` jika ada, mengeksekusi dengan `$this->bindings`, dan mengembalikan `$stmt->rowCount()`.
- **`executeStatement(string $sql, array $bindings = []): PDOStatement`** (`protected`): Menjalankan `$this->pdo->prepare($sql)` lalu `$stmt->execute($bindings)` dan mengembalikan `PDOStatement`.

---

## 4. Contoh Penggunaan & Interaksi

```php
use Core\Database\QueryBuilder;

// Select dengan filter, join, dan urutan
$users = QueryBuilder::table('users')
    ->select(['users.id', 'users.name', 'profiles.bio'])
    ->leftJoin('profiles', 'profiles.user_id', '=', 'users.id')
    ->where('users.status', 'active')
    ->whereNotNull('users.email_verified_at')
    ->latest('users.created_at')
    ->limit(10)
    ->get();

// Insert, Update, dan Delete
$newId = QueryBuilder::table('logs')->insert([
    'message' => 'User login',
    'created_at' => date('Y-m-d H:i:s'),
]);

$updated = QueryBuilder::table('users')
    ->where('id', '=', 5)
    ->update(['status' => 'inactive']);

$deleted = QueryBuilder::table('logs')
    ->where('id', '=', $newId)
    ->delete();
```

**Interaksi dengan Komponen Lain**:
- Menggunakan `Connection::getPdo()` sebagai koneksi default.
- Menjadi mesin eksekusi di balik `Model` (`query()`, `save()`, `delete()`, `find()`, dan `__callStatic()`).

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **Keamanan Prepared Statements**: Semua nilai kondisi `WHERE`, `INSERT`, dan `UPDATE` dipisahkan ke array `$bindings` dan dieksekusi melalui `PDO::prepare()` + `PDOStatement::execute()`.
- **Fleksibilitas `where()` 2 atau 3 Argumen**: Developer bisa menulis `where('role', 'admin')` (otomatis `=`) ataupun `where('age', '>=', 18)`.
- **Dual Mode Output**: Bisa mengembalikan array asosiatif murni untuk query ringan, atau otomatis ter-hidrasi menjadi objek `Model` saat `asModel()` aktif.
- **Catatan Teknis pada `update()` dan `delete()`**: Pada implementasi saat ini, kompilasi klausa `WHERE` di dalam `update()` dan `delete()` memproses kondisi `WHERE` bertipe `basic` (`where()` / `orWhere()`).
