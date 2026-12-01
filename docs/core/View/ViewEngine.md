# `Core\View\ViewEngine`

- **Path Sumber**: `core/View/ViewEngine.php`
- **Namespace / Jenis**: `Core\View` / Class (`Core\View\ViewEngine`)
- **Peran Utama**: Native PHP View Engine berbasis arsitektur Layout, Block/Section, dan Partial tanpa parser sintaks pihak ketiga, lengkap dengan isolasi variabel dan helper escaping HTML.

---

## 1. Gambaran Umum & Konsep Sederhana

`Core\View\ViewEngine` adalah mesin perender halaman HTML di Nexus Framework. Alih-alih menciptakan bahasa template baru yang harus dikompilasi ulang (seperti Blade atau Twig), engine ini langsung mengeksekusi file `.php` murni menggunakan `include` dan output buffering (`ob_start` / `ob_get_clean`) sehingga sangat cepat.

Konsep kerjanya memakai sistem **Layout & Block/Section**:
- Di dalam file halaman view, Anda bisa memanggil `$this->layout('layouts/main')` serta mengisi bagian-bagian seperti `$this->block('title', 'Beranda')` atau `$this->block('content') ... $this->endBlock()`.
- Di dalam file layout, bagian tersebut ditampilkan memakai `$this->yield('title')` dan `$this->yield('content')`.
- Jika halaman memakai layout tetapi tidak mendefinisikan blok `'content'`, seluruh hasil output halaman otomatis dijadikan isi blok `'content'`.

---

## 2. Properti / Konstanta / Key Konfigurasi Utama

| Properti | Visibilitas & Tipe | Fungsi |
| :--- | :--- | :--- |
| `$viewsPath` | `protected string` | Direktori root file view (default `base_path('resources/views')`). |
| `$layout` | `protected ?string` | Nama file layout aktif yang dideklarasikan oleh view. |
| `$layoutData` | `protected array<string, mixed>` | Data tambahan yang dikirim ke layout melalui `layout()`. |
| `$blocks` | `protected array<string, string>` | Penyimpanan konten HTML dari setiap block/section yang sudah ditutup. |
| `$blockStack` | `protected array<int, string>` | Stack nama block yang sedang dibuka untuk dicocokkan saat `endBlock()`. |
| `$data` | `protected array<string, mixed>` | Variabel data yang di-passing ke `render()`. |

---

## 3. Method / Fungsi Utama

### Konstruktor & Rendering Utama
- `__construct(?string $viewsPath = null)`: Menentukan `$this->viewsPath` (default ke `resources/views`).
- `public function render(string $view, array $data = []): string`:
  1. Menyimpan `$this->data = $data` dan menyelesaikan path via `resolveViewPath($view)`.
  2. Mengevaluasi file view utama via `evaluateTemplate()`.
  3. Jika `$this->layout !== null`:
     - Jika `$this->blocks['content']` belum diset secara eksplisit, mengisinya dengan output view utama (`$viewContent`).
     - Menggabungkan `$this->data` dengan `$this->layoutData`, me-reset `$this->layout = null` (mencegah rekursi tak terbatas), lalu mengevaluasi file layout.
  4. Jika tidak ada layout, langsung mengembalikan `$viewContent`.

### Manajemen Layout, Block/Section & Partial
- `public function layout(string $layout, array $data = []): void`: Menetapkan layout pembungkus dan menggabungkan `$data` tambahan ke `$this->layoutData`.
- `public function block(string $name, ?string $content = null): void`: Jika `$content` diberikan, langsung mengisi `$this->blocks[$name]`. Jika `null`, mendorong `$name` ke `$this->blockStack` dan memulai output buffer (`ob_start()`).
- `public function endBlock(): void`: Menutup output buffer terakhir dan menyimpannya ke `$this->blocks[$name]`. Melempar `RuntimeException` jika `$this->blockStack` kosong.
- `public function section(string $name, ?string $content = null): void` & `endSection(): void`: Alias untuk `block()` dan `endBlock()`.
- `public function yield(string $name, string $default = ''): string`: Mengembalikan isi block `$name` atau `$default` jika tidak ada.
- `public function hasBlock(string $name): bool`: Mengecek apakah block tersedia dan tidak kosong setelah di-`trim()`.
- `public function include(string $partial, array $data = []): string`: Merender file partial dengan menggabungkan `$this->data` dan `$data` lokal partial.

### Keamanan & Evaluasi Internal
- `public function e(mixed $value): string`: Melakukan escaping HTML (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) untuk mencegah serangan XSS.
- `protected function evaluateTemplate(string $filePath, array $data): string`: Mengecek keberadaan file (melempar `RuntimeException` jika tidak ada), mengekstrak variabel dengan `extract($data, EXTR_SKIP)`, menangkap output dengan `ob_start()`, membersihkan buffer jika terjadi `Throwable`, lalu mengikat closure ke `$this` (`$renderClosure->call($this)`) sehingga `$this->layout()`, `$this->block()`, `$this->e()`, dll. dapat dipanggil langsung di template.
- `protected function resolveViewPath(string $view): string`: Mengonversi notasi titik (`'pages.welcome'`) menjadi garis miring (`'pages/welcome'`), menambahkan ekstensi `.php` jika belum ada, dan menggabungkannya dengan `$this->viewsPath`.

---

## 4. Alur Penggunaan & Interaksi

1. Helper `view('pages/welcome', $data)` di `core/helpers.php` menginstansiasi `new ViewEngine()`, memanggil `$engine->render(...)`, dan membungkus hasilnya ke `Response::html()`.
2. Di dalam file view (`resources/views/...`), developer memanggil `$this->layout(...)`, `$this->block(...)`, `$this->include(...)`, dan `$this->e(...)` karena closure evaluasi diikat ke instance `ViewEngine`.
3. Di dalam layout, fungsi global `vite(...)` dipanggil untuk menyisipkan tag CSS/JS dari `ViteAsset`.

---

## 5. Poin Penting untuk Dijelaskan (Talking Points)

- **100% Native PHP Performance**: Tanpa overhead kompilasi file cache atau regex parser sintaks khusus.
- **Variable Scope Isolation via Closure Binding**: `extract($data, EXTR_SKIP)` dijalankan di dalam closure terisolasi yang di-bind ke `$this` (`ViewEngine`), sehingga variabel internal engine tetap aman namun method helper `$this->e()`, `$this->yield()`, dll. tetap bisa diakses di template.
- **Fallback Block `content` Otomatis**: View sederhana yang memakai layout tidak wajib membungkus seluruh HTML di dalam `block('content')` ... `endBlock()`.
