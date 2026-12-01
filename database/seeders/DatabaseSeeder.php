<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\BusinessImage;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // ==========================================
        // 1. CREAR USUARIOS
        // ==========================================
        
        // Usuario administrador
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@berisso.com'],
            [
                'name' => 'Administrador',
                'password' => bcrypt('admin123'),
                'is_admin' => true,
            ]
        );

        // Usuario de prueba (comerciante)
        $testUser = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Usuario Test',
                'password' => bcrypt('password'),
                'is_admin' => false,
            ]
        );

        // Usuario de Marcelo (comerciante)
        $testUser = User::firstOrCreate(
            ['email' => 'marcelo@berisso.com'],
            [
                'name' => 'Marcelo',
                'password' => bcrypt('marcelo123'),
                'is_admin' => false,
            ]
        );

        // Usuario de Romina (comerciante)
        $testUser = User::firstOrCreate(
            ['email' => 'Romina@berisso.com'],
            [
                'name' => 'Romina',
                'password' => bcrypt('romina123'),
                'is_admin' => false,
            ]
        );

        // Usuario de German (comerciante)
        $testUser = User::firstOrCreate(
            ['email' => 'German@berisso.com'],
            [
                'name' => 'German',
                'password' => bcrypt('german123'),
                'is_admin' => false,
            ]
        );
        // Usuario comerciante adicional
        $comercianteUser = User::firstOrCreate(
            ['email' => 'comerciante@berisso.com'],
            [
                'name' => 'Comerciante Local',
                'password' => bcrypt('comerciante123'),
                'is_admin' => false,
            ]
        );

        $this->command->info('✅ Usuarios creados:');
        $this->command->info('   👤 Admin: admin@berisso.com / admin123');
        $this->command->info('   👤 Test: test@example.com / password');
        $this->command->info('   👤 Comerciante: comerciante@berisso.com / comerciante123');

        // ==========================================
        // 2. CREAR CATEGORÍAS (TODAS ACTUALIZADAS)
        // ==========================================
        
        $categories = [
            // Nuevas categorías (orden deseado)
            ['name' => 'Ropa / Calzado', 'slug' => 'ropa-calzado'],
            ['name' => 'Panadería', 'slug' => 'panaderia'],
            ['name' => 'Confitería', 'slug' => 'confiteria'],
            ['name' => 'Kiosco', 'slug' => 'kiosco'],
            ['name' => 'Ferretería', 'slug' => 'ferreteria'],
            ['name' => 'Farmacia', 'slug' => 'farmacia'],
            ['name' => 'Verdulería / Frutería', 'slug' => 'verduleria-fruteria'],
            ['name' => 'Electrónica', 'slug' => 'electronica'],
            ['name' => 'Peluquería / Barbería', 'slug' => 'peluqueria-barberia'],
            ['name' => 'Restaurante / Cafetería', 'slug' => 'restaurante-cafeteria'],
            ['name' => 'Otro', 'slug' => 'otro'],
            
            // Categorías existentes
            ['name' => 'Almacén', 'slug' => 'almacen'],
            ['name' => 'Carnicería', 'slug' => 'carniceria'],
            ['name' => 'Comercio', 'slug' => 'comercio'],
            ['name' => 'Gastronomía', 'slug' => 'gastronomia'],
            ['name' => 'Salud', 'slug' => 'salud'],
            ['name' => 'Servicios', 'slug' => 'servicios'],
            ['name' => 'Turismo', 'slug' => 'turismo'],
            ['name' => 'Pescadería', 'slug' => 'pescaderia'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name']]
            );
        }

        $this->command->info('✅ Categorías creadas: ' . count($categories));

        // ==========================================
        // 3. FUNCIÓN AUXILIAR PARA CREAR NEGOCIOS
        // ==========================================
        
        $createBusiness = function($businessData, $user) {
            $category = Category::where('slug', $businessData['category_slug'])->first();
            $slug = Str::slug($businessData['name']);
            
            // Asegurar slug único
            $originalSlug = $slug;
            $counter = 1;
            while (Business::where('slug', $slug)->exists()) {
                $slug = $originalSlug . '-' . $counter++;
            }
            
            // Crear carpeta para el negocio
            $folderPath = "businesses/{$slug}";
            
            // Procesar imágenes si hay
            $imagePath = null;
            $galleryImages = [];
            
            // Si se proporciona una imagen principal en el seeder
            if (isset($businessData['image_url'])) {
                $imagePath = $businessData['image_url'];
            }
            
            // Crear el negocio
            $business = Business::create([
                'user_id' => $user->id,
                'name' => $businessData['name'],
                'slug' => $slug,
                'category_id' => $category?->id,
                'description' => $businessData['description'],
                'address' => $businessData['address'],
                'latitude' => $businessData['latitude'] ?? null,
                'longitude' => $businessData['longitude'] ?? null,
                'phone' => $businessData['phone'],
                'website' => $businessData['website'] ?? null,
                'hours' => $businessData['hours'] ?? null,
                'email_lugar' => $businessData['email_lugar'] ?? null,
                'facebook' => $businessData['facebook'] ?? null,
                'instagram' => $businessData['instagram'] ?? null,
                'image' => $imagePath,
                'status' => $businessData['status'] ?? 'approved',
                'published' => $businessData['status'] === 'approved' ? true : false,
                'approved_at' => $businessData['status'] === 'approved' ? now() : null,
                'approved_by' => $businessData['status'] === 'approved' ? $user->id : null,
            ]);
            
            // Agregar imágenes de galería si hay
            if (isset($businessData['gallery']) && is_array($businessData['gallery'])) {
                foreach ($businessData['gallery'] as $index => $imgUrl) {
                    BusinessImage::create([
                        'business_id' => $business->id,
                        'image_url' => $imgUrl,
                        'order' => $index,
                    ]);
                }
            }
            
            return $business;
        };
        

        // ==========================================
        // 6. RESUMEN FINAL
        // ==========================================

        $totalBusinesses = Business::count();
        $approvedBusinesses = Business::where('status', 'approved')->count();
        $pendingBusinesses = Business::where('status', 'pending')->count();
        $totalImages = BusinessImage::count();

        $this->command->info('✅ Seeding completado exitosamente!');
        $this->command->info('📊 Resumen:');
        $this->command->info("   📦 Total de negocios: {$totalBusinesses}");
        $this->command->info("   ✅ Aprobados: {$approvedBusinesses}");
        $this->command->info("   ⏳ Pendientes: {$pendingBusinesses}");
        $this->command->info("   🖼️ Imágenes totales: {$totalImages}");
        $this->command->info('');
        $this->command->info('👤 Credenciales de acceso:');
        $this->command->info('   🔑 Admin: admin@berisso.com / admin123');
        $this->command->info('   🔑 Test: test@example.com / password');
        $this->command->info('   🔑 Comerciante: comerciante@berisso.com / comerciante123');
    }
}