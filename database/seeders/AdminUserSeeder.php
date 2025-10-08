<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Client;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles if they don't exist
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'api']);
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
        $providerRole = Role::firstOrCreate(['name' => 'provider', 'guard_name' => 'api']);
        $staffRole = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'api']);
        $clientRole = Role::firstOrCreate(['name' => 'client', 'guard_name' => 'api']);

        // Create permissions if they don't exist
        $permissions = [
            'manage_users',
            'manage_providers',
            'manage_staff',
            'manage_clients',
            'manage_bookings',
            'manage_payments',
            'manage_services',
            'manage_reviews',
            'view_analytics',
            'manage_system_settings',
            'verify_providers',
            'manage_roles_permissions'
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'api']);
        }

        // Give super admin all permissions
        $superAdminRole->givePermissionTo(Permission::all());

        // Give admin most permissions except system settings
        $adminRole->givePermissionTo([
            'manage_users',
            'manage_providers',
            'manage_staff',
            'manage_clients',
            'manage_bookings',
            'manage_payments',
            'manage_services',
            'manage_reviews',
            'view_analytics',
            'verify_providers'
        ]);

        // Create Super Admin User
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@marketkonet.com'],
            [
                'name' => 'Super Administrator',
                'email' => 'superadmin@marketkonet.com',
                'password' => Hash::make('superadmin123'),
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        // Assign super admin role
        $superAdmin->assignRole('super_admin');

        // Create Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@marketkonet.com'],
            [
                'name' => 'Administrator',
                'email' => 'admin@marketkonet.com',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        // Assign admin role
        $admin->assignRole('admin');

        // Create multiple test providers
        $providers = [
            [
                'name' => 'ABC Cleaning Services',
                'email' => 'provider1@marketkonet.com',
                'business_name' => 'ABC Cleaning Services',
                'business_type' => 'Cleaning Services',
                'website' => 'https://abccleaning.com',
                'description' => 'Professional residential and commercial cleaning services'
            ],
            [
                'name' => 'XYZ Home Repairs',
                'email' => 'provider2@marketkonet.com',
                'business_name' => 'XYZ Home Repairs',
                'business_type' => 'Home Repairs',
                'website' => 'https://xyzrepairs.com',
                'description' => 'Expert home repair and maintenance services'
            ],
            [
                'name' => 'Green Garden Landscaping',
                'email' => 'provider3@marketkonet.com',
                'business_name' => 'Green Garden Landscaping',
                'business_type' => 'Landscaping',
                'website' => 'https://greengarden.com',
                'description' => 'Beautiful landscaping and garden maintenance'
            ]
        ];

        foreach ($providers as $index => $providerData) {
            $provider = User::firstOrCreate(
                ['email' => $providerData['email']],
                [
                    'name' => $providerData['name'],
                    'email' => $providerData['email'],
                    'password' => Hash::make('provider123'),
                    'role' => 'provider',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );

            $provider->assignRole('provider');

            // Create provider profile
            $provider->provider()->create([
                'business_name' => $providerData['business_name'],
                'business_type' => $providerData['business_type'],
                'registration_number' => 'REG' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'address' => ($index + 1) . ' Provider Street, City, State',
                'website' => $providerData['website'],
                'description' => $providerData['description'],
                'tax_number' => 'TAX' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'verification_status' => 'verified'
            ]);

            // Create provider profile
            $provider->profile()->create([
                'address' => ($index + 1) . ' Provider Street, City, State',
                'emergency_contact' => '+123456789' . $index
            ]);
        }

        // Create multiple test clients
        $clients = [
            [
                'name' => 'John Smith',
                'email' => 'client1@marketkonet.com',
                'address' => '123 Client Street, City, State'
            ],
            [
                'name' => 'Sarah Johnson',
                'email' => 'client2@marketkonet.com',
                'address' => '456 Client Avenue, City, State'
            ],
            [
                'name' => 'Mike Wilson',
                'email' => 'client3@marketkonet.com',
                'address' => '789 Client Road, City, State'
            ]
        ];

        foreach ($clients as $index => $clientData) {
            $client = User::firstOrCreate(
                ['email' => $clientData['email']],
                [
                    'name' => $clientData['name'],
                    'email' => $clientData['email'],
                    'password' => Hash::make('client123'),
                    'role' => 'client',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );

            $client->assignRole('client');

            // Create client profile
            $client->profile()->create([
                'address' => $clientData['address'],
                'emergency_contact' => '+123456789' . ($index + 10)
            ]);

            // Create client record
            Client::firstOrCreate(
                ['user_id' => $client->id],
                [
                    'user_id' => $client->id,
                    'status' => 'active',
                    'total_bookings' => rand(0, 10),
                    'total_spent' => rand(100, 2000),
                    'average_rating' => rand(35, 50) / 10, // 3.5 to 5.0 rating
                    'last_booking_at' => now()->subDays(rand(1, 30)),
                ]
            );
        }

        // Create staff members for each provider
        $staffMembers = [
            [
                'name' => 'Alice Cleaner',
                'email' => 'staff1@marketkonet.com',
                'role' => 'Senior Cleaner',
                'provider_index' => 0
            ],
            [
                'name' => 'Bob Repairman',
                'email' => 'staff2@marketkonet.com',
                'role' => 'Handyman',
                'provider_index' => 1
            ],
            [
                'name' => 'Carol Gardener',
                'email' => 'staff3@marketkonet.com',
                'role' => 'Landscape Designer',
                'provider_index' => 2
            ],
            [
                'name' => 'David Assistant',
                'email' => 'staff4@marketkonet.com',
                'role' => 'Junior Cleaner',
                'provider_index' => 0
            ]
        ];

        foreach ($staffMembers as $index => $staffData) {
            $staff = User::firstOrCreate(
                ['email' => $staffData['email']],
                [
                    'name' => $staffData['name'],
                    'email' => $staffData['email'],
                    'password' => Hash::make('staff123'),
                    'role' => 'staff',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );

            $staff->assignRole('staff');

            // Get the provider for this staff member
            $provider = User::where('email', $providers[$staffData['provider_index']]['email'])->first();
            
            // Create staff profile
            $staff->staff()->create([
                'provider_id' => $provider->provider->id,
                'user_id' => $staff->id,
                'role' => $staffData['role'],
                'status' => 'active'
            ]);

            // Create staff profile
            $staff->profile()->create([
                'address' => ($index + 1) . ' Staff Street, City, State',
                'emergency_contact' => '+123456789' . ($index + 20)
            ]);
        }

        $this->command->info('✅ ADMIN USERS CREATED:');
        $this->command->info('   Super Admin: superadmin@marketkonet.com (superadmin123)');
        $this->command->info('   Admin: admin@marketkonet.com (admin123)');
        $this->command->newLine();

        $this->command->info('✅ PROVIDER USERS CREATED:');
        $this->command->info('   ABC Cleaning: provider1@marketkonet.com (provider123)');
        $this->command->info('   XYZ Home Repairs: provider2@marketkonet.com (provider123)');
        $this->command->info('   Green Garden: provider3@marketkonet.com (provider123)');
        $this->command->newLine();

        $this->command->info('✅ CLIENT USERS CREATED:');
        $this->command->info('   John Smith: client1@marketkonet.com (client123)');
        $this->command->info('   Sarah Johnson: client2@marketkonet.com (client123)');
        $this->command->info('   Mike Wilson: client3@marketkonet.com (client123)');
        $this->command->newLine();

        $this->command->info('✅ STAFF USERS CREATED:');
        $this->command->info('   Alice Cleaner: staff1@marketkonet.com (staff123) - ABC Cleaning');
        $this->command->info('   Bob Repairman: staff2@marketkonet.com (staff123) - XYZ Repairs');
        $this->command->info('   Carol Gardener: staff3@marketkonet.com (staff123) - Green Garden');
        $this->command->info('   David Assistant: staff4@marketkonet.com (staff123) - ABC Cleaning');
        $this->command->newLine();

        $this->command->info('🎉 COMPLETE USER ECOSYSTEM CREATED!');
        $this->command->info('   Total Users: ' . User::count());
        $this->command->info('   - 2 Admin users');
        $this->command->info('   - 3 Provider users');
        $this->command->info('   - 3 Client users');
        $this->command->info('   - 4 Staff users');
        $this->command->newLine();
        $this->command->info('🚀 Ready for testing all user roles and interactions!');
    }
}