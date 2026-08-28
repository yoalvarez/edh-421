<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ArticleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = $this->seedCategories();
        $author = User::itAdmins()->first() ?? User::first();
        $authorId = $author->id;
        $authorName = $author->name;

        $jsonPath = database_path('seeders/data/articles.json');
        
        if (!file_exists($jsonPath)) {
            $this->command->error("File articles.json tidak ditemukan di {$jsonPath}");
            return;
        }

        $jsonContent = file_get_contents($jsonPath);
        $articles = json_decode($jsonContent, true);

        if (!$articles) {
            $this->command->error("Format JSON pada articles.json tidak valid.");
            return;
        }

        $this->command->info("Menyemai " . count($articles) . " artikel dari file JSON...");

        foreach ($articles as $index => $data) {
            $data['user_id'] = $authorId;
            $data['author_name'] = $authorName;
            $data['slug'] = Str::slug($data['title']);
            $data['status'] = 'published';
            $data['published_at'] = now()->subDays(rand(1, 100)); // Variasi tanggal publikasi
            $data['views'] = rand(10, 500); // Simulasi jumlah view
            
            // Map category_id dari file JSON ke ID kategori di database
            // Di JSON, 1 = Tutorial, 2 = Tips & Trik, 3 = Troubleshooting, 4 = Keamanan, 5 = Berita
            $categoryMap = [
                1 => $categories['tutorial'] ?? null,
                2 => $categories['tips-trik'] ?? null,
                3 => $categories['troubleshooting'] ?? null,
                4 => $categories['keamanan'] ?? null,
                5 => $categories['berita'] ?? null,
            ];
            
            $data['category_id'] = $categoryMap[$data['category_id']] ?? null;

            Article::query()->updateOrCreate(
                ['slug' => $data['slug']],
                $data,
            );
        }
        
        $this->command->info("Selesai menyemai artikel.");
    }

    /**
     * Ensure thematic categories exist and return a name => id map.
     */
    private function seedCategories(): array
    {
        $items = [
            ['name' => 'Tutorial',        'slug' => 'tutorial',        'description' => 'Panduan langkah demi langkah seputar penggunaan sistem dan perangkat IT.'],
            ['name' => 'Tips & Trik',     'slug' => 'tips-trik',       'description' => 'Tips praktis untuk produktivitas, perawatan perangkat, dan pengelolaan administrasi.'],
            ['name' => 'Troubleshooting', 'slug' => 'troubleshooting', 'description' => 'Solusi masalah teknis yang umum dihadapi pengguna kantor.'],
            ['name' => 'Keamanan',        'slug' => 'keamanan',        'description' => 'Edukasi keamanan informasi, akun, dan data instansi.'],
            ['name' => 'Berita',          'slug' => 'berita',          'description' => 'Pengumuman dan informasi terbaru seputar layanan IT.'],
        ];

        $map = [];
        foreach ($items as $item) {
            $category = Category::query()->updateOrCreate(
                ['slug' => $item['slug']],
                $item + ['is_active' => true],
            );
            $map[$item['slug']] = $category->id;
        }

        return $map;
    }
}
