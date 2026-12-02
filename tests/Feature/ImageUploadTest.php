<?php

namespace Tests\Feature;

use App\Models\Booker;
use App\Models\Brand;
use App\Models\KhataAccount;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_a_brand_logo_is_stored_publicly_and_returned_as_a_url(): void
    {
        $this->actingAs(User::factory()->salesman()->create(), 'sanctum')
            ->post(route('api.v1.brands.store'), [
                'name' => 'Hilal Foods',
                'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.logo_url', fn (?string $url) => str_contains((string) $url, '/storage/brands/logo/'));

        $brand = Brand::firstOrFail();
        Storage::disk('public')->assertExists($brand->logo_path);
    }

    public function test_replacing_an_image_deletes_the_old_file(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->salesman()->create();
        $payload = fn (UploadedFile $image) => [
            '_method' => 'PUT',
            'brand_id' => $product->brand_id,
            'unit_id' => $product->unit_id,
            'name' => $product->name,
            'pieces_per_unit' => 1,
            'cost_price' => 10,
            'sale_price' => 1,
            'image' => $image,
        ];

        $this->actingAs($user, 'sanctum')->post(route('api.v1.products.update', $product), $payload(UploadedFile::fake()->image('a.jpg')), ['Accept' => 'application/json'])->assertOk();
        $first = $product->fresh()->image_path;

        $this->actingAs($user, 'sanctum')->post(route('api.v1.products.update', $product), $payload(UploadedFile::fake()->image('b.jpg')), ['Accept' => 'application/json'])->assertOk();
        $second = $product->fresh()->image_path;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_an_image_can_be_removed(): void
    {
        $admin = User::factory()->administrator()->create();
        $booker = Booker::factory()->create();
        $booker->replaceImage('avatar', UploadedFile::fake()->image('a.jpg'));
        $booker->save();
        $path = $booker->avatar_path;

        $this->actingAs($admin)
            ->put(route('admin.bookers.update', $booker), [
                'name' => $booker->name,
                'visit_days' => ['1'],
                'remove_avatar' => '1',
            ])
            ->assertRedirect(route('admin.bookers.index'));

        $this->assertNull($booker->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_only_images_up_to_5mb_are_accepted(): void
    {
        $user = User::factory()->salesman()->create();

        $this->actingAs($user, 'sanctum')
            ->post(route('api.v1.suppliers.store'), [
                'name' => 'Rashid',
                'avatar' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar']);

        $this->actingAs($user, 'sanctum')
            ->post(route('api.v1.suppliers.store'), [
                'name' => 'Rashid',
                'avatar' => UploadedFile::fake()->image('huge.jpg')->size(6000),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar']);

        $this->assertSame(0, Supplier::count());
    }

    public function test_deleting_a_record_deletes_its_images(): void
    {
        $brand = Brand::factory()->create();
        $brand->replaceImage('logo', UploadedFile::fake()->image('logo.png'));
        $brand->save();
        $path = $brand->logo_path;

        $this->actingAs(User::factory()->administrator()->create(), 'sanctum')
            ->deleteJson(route('api.v1.brands.destroy', $brand))
            ->assertNoContent();

        Storage::disk('public')->assertMissing($path);
    }

    public function test_cnic_images_are_private_and_served_only_through_the_authorized_route(): void
    {
        $salesman = User::factory()->salesman()->create();

        $response = $this->actingAs($salesman, 'sanctum')
            ->post(route('api.v1.khata-accounts.store'), [
                'first_name' => 'Bilal',
                'phone' => '03001234567',
                'monthly_limit' => 0,
                'payment_day' => 5,
                'avatar' => UploadedFile::fake()->image('face.jpg'),
                'cnic_front' => UploadedFile::fake()->image('front.jpg'),
                'cnic_back' => UploadedFile::fake()->image('back.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $account = KhataAccount::firstOrFail();
        Storage::disk('local')->assertExists($account->cnic_front_path);
        Storage::disk('public')->assertMissing($account->cnic_front_path);
        $this->assertStringContainsString('/api/v1/khata-accounts/'.$account->id.'/cnic/front', $response->json('data.cnic_front_url'));
        $this->assertNotNull($response->json('data.avatar_url'));

        $this->actingAs($salesman, 'sanctum')
            ->get(route('api.v1.khata.cnic', [$account, 'front']))
            ->assertOk();
    }

    public function test_cnic_images_require_khata_access(): void
    {
        $account = KhataAccount::factory()->create();
        $account->replaceImage('cnic_front', UploadedFile::fake()->image('front.jpg'));
        $account->save();

        $this->get(route('admin.khata.cnic', [$account, 'front']))->assertRedirect(route('login'));

        $noKhataAccess = User::factory()->create();
        $this->actingAs($noKhataAccess)->get(route('admin.khata.cnic', [$account, 'front']))->assertForbidden();

        $this->actingAs(User::factory()->salesman()->create())->get(route('admin.khata.cnic', [$account, 'back']))->assertNotFound();
    }

    public function test_staff_can_set_their_own_profile_photo(): void
    {
        $user = User::factory()->salesman()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => UploadedFile::fake()->image('me.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();
        Storage::disk('public')->assertExists($user->avatar_path);
        $this->assertStringContainsString('/storage/users/avatar/', (string) $user->avatar);
    }
}
