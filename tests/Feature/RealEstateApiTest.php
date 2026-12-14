<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Carousel;
use App\Models\User;
use App\Services\RealEstateUsers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RealEstateApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_identity_can_log_in_and_use_a_sanctum_token(): void
    {
        $admin = $this->admin();
        $salt = str_repeat('a', 16);
        $hash = hash_pbkdf2('sha512', 'Example-password', $salt, 100000, 32, true);
        $admin->update(['PasswordHash' => base64_encode("\x01".pack('NNN', 2, 100000, 16).$salt.$hash)]);

        $this->getJson('/api/User')->assertUnauthorized();
        $token = $this->postJson('/api/Login/login', [
            'Email' => 'admin@example.test',
            'Password' => 'Example-password',
        ])->assertOk()->assertJsonPath('role', 'Admin')->json('token');

        $this->withToken($token)->getJson('/api/User/'.$admin->Id)
            ->assertOk()->assertJsonPath('email', 'admin@example.test')
            ->assertJsonMissingPath('password');
    }

    public function test_product_uploads_and_filtering_keep_the_legacy_payload(): void
    {
        Storage::fake('legacy_media');
        $this->withToken($this->admin()->createToken('test')->plainTextToken);
        $upload = UploadedFile::fake()->createWithContent('house.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+'.
            'X2i8AAAAASUVORK5CYII='
        ));

        $this->post('/api/Product/CreateProduct', [
            'ProductName' => 'House',
            'ProductCode' => 'H001',
            'Price' => '500',
            'RoomCount' => '0',
            'ProductFiles' => ['ImgFile' => [$upload]],
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('status', true);

        $result = $this->postJson('/api/Product/FilterProductList', ['RoomCount' => 0, 'MinPrice' => 400])
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.productName', 'House')
            ->assertJsonPath('0.images.0.name', 'house.png')->json('0');
        $this->get('/'.$result['images'][0]['filePath'])->assertOk();
        $updated = $this->postJson('/api/Product/UpdateProductDes', [
            'ID' => $result['id'],
            'ProductName' => 'Updated house',
            'Status' => false,
            'Images' => [],
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', false)
            ->assertJsonPath('data.productName', 'Updated house')
            ->assertJsonPath('data.images', [])
            ->json('data');
        $this->getJson('/api/Product/UpdateProduct?id='.$result['id'])
            ->assertOk()->assertExactJson($updated);
        $this->postJson('/api/Product/DeleteProduct?id='.$result['id'])->assertOk();
        $this->getJson('/api/Product/ProductList')->assertExactJson([]);
    }

    public function test_carousel_update_returns_the_saved_details_and_image_path(): void
    {
        $this->withToken($this->admin()->createToken('test')->plainTextToken);
        $slide = Carousel::create([
            'car01uin' => 'test-slide',
            'car01title' => 'Original title',
            'car01description' => '',
            'car01link' => '',
            'car01status' => true,
            'car01deleted' => false,
            'car01created_date' => now(),
            'car01created_name' => 'Admin',
            'car01updated_date' => now(),
            'car01updated_name' => 'Admin',
            'car01img_name' => 'slide.png',
            'car01img_path' => 'CaruoselImages/2026/12/slide.png',
        ]);

        $updated = $this->postJson('/api/Caruosel/CaruoselInfoUpdate', [
            'ID' => $slide->getKey(),
            'CaruoselTitle' => 'Updated title',
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.caruoselTitle', 'Updated title')
            ->assertJsonPath('data.imagePath', 'CaruoselImages/2026/12/slide.png')
            ->json('data');

        $this->getJson('/api/Caruosel/CaruoselInfoUpdate?id='.$slide->getKey())
            ->assertOk()->assertExactJson($updated);
    }

    public function test_password_reset_requires_a_valid_single_use_code(): void
    {
        $admin = $this->admin();
        DB::table('real_estate_password_codes')->insert([
            'user_id' => $admin->Id,
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(30),
        ]);
        $data = [
            'Email' => 'admin@example.test',
            'NewPassword' => 'Another-password',
            'ConfirmPassword' => 'Another-password',
        ];

        $this->postJson('/api/Login/reset-password', $data)->assertUnprocessable();
        $this->postJson('/api/Login/reset-password', $data + ['GeneratedOTPCode' => '000000'])->assertBadRequest();
        $this->postJson('/api/Login/reset-password', $data + ['GeneratedOTPCode' => '123456'])->assertOk();
        $this->postJson('/api/Login/reset-password', $data + ['GeneratedOTPCode' => '123456'])->assertBadRequest();
        $this->assertTrue(Hash::check('Another-password', $admin->fresh()->PasswordHash));
    }

    public function test_public_contact_submissions_do_not_expose_private_lists(): void
    {
        $this->postJson('/api/ApplicationForm/FormSubmit', [
            'FirstName' => 'Example',
            'EmailAddress' => 'contact@example.test',
        ])->assertOk()->assertJsonPath('status', true);
        $this->postJson('/api/Lead/CreateLead', ['FirstName' => 'Example'])->assertOk();
        $this->getJson('/api/Lead/leadList')->assertUnauthorized();
        $this->getJson('/api/ApplicationForm/ApplicationFormList')->assertUnauthorized();
    }

    public function test_catalogue_categories_and_subcategories_use_legacy_response_names(): void
    {
        $this->withToken($this->admin()->createToken('test')->plainTextToken);
        $this->postJson('/api/MenuCategory/CreateMenuCategory', [
            'CategoryName' => 'Homes',
            'CategoryCode' => 'HOME',
        ])->assertOk();
        $category = $this->getJson('/api/MenuCategory/CategoryList')
            ->assertOk()->assertJsonPath('0.categoryTitle', 'Homes')->json('0');

        $this->postJson('/api/MenuSubCategory/CreateSubMenuCategory', [
            'CategoryId' => $category['id'],
            'SubCategoryName' => 'Houses',
            'SubCategoryCode' => 'HOUSE',
        ])->assertOk();
        $this->getJson('/api/MenuSubCategory/SubCategoryListWithCategoryID?id='.$category['id'])
            ->assertOk()->assertJsonPath('0.categoryTitle', 'Homes')
            ->assertJsonPath('0.subCategoryTitle', 'Houses');
    }

    public function test_an_ordinary_account_cannot_manage_users_or_list_applications(): void
    {
        $user = app(RealEstateUsers::class)->save([
            'username' => 'customer',
            'email' => 'customer@example.test',
            'firstname' => 'A',
            'lastname' => 'Customer',
            'password' => 'Example-password',
        ]);
        $this->withToken($user->createToken('test')->plainTextToken);

        $this->getJson('/api/User')->assertForbidden();
        $this->getJson('/api/ApplicationForm/ApplicationFormList')->assertForbidden();
    }

    public function test_listing_editor_can_publish_and_update_agents_with_scoped_access(): void
    {
        $staff = app(RealEstateUsers::class)->save([
            'username' => 'listing-staff',
            'email' => 'listing@example.test',
            'firstname' => 'Listing',
            'lastname' => 'Staff',
            'password' => 'Example-password',
        ]);
        $this->actingAs($this->admin(), 'sanctum')
            ->postJson('/api/Agent/CreateAgent', ['AgentCode' => '001', 'AgentName' => 'Test Agent'])
            ->assertOk();
        $id = Agent::query()->firstOrFail()->getKey();

        $this->actingAs($staff, 'sanctum')->getJson('/api/Agent/UpdateAgents?id='.$id)->assertForbidden();
        $this->postJson('/api/Product/CreateProduct')->assertForbidden();

        $this->artisan('real-estate:grant-listing-editor', ['username' => 'listing-staff'])->assertSuccessful();
        $this->actingAs($staff->fresh(), 'sanctum');
        $this->postJson('/api/Product/CreateProduct', [
            'ProductCode' => 'H002',
            'ProductName' => 'New house',
            'Details' => '<p onclick="void(0)"><strong>Four rooms</strong></p>',
        ])->assertOk();
        $this->getJson('/api/Product/ProductList')->assertOk()
            ->assertJsonPath('0.details', '<p><strong>Four rooms</strong></p>');

        $this->getJson('/api/Agent/UpdateAgents?id='.$id)->assertOk()->assertJsonPath('canDelete', false);
        $this->post('/api/Agent/UpdateAgents', [
            'id' => $id,
            'description' => '<p>A <em>new</em> biography.</p>',
            'status' => '0',
        ], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonPath('data.description', '<p>A <em>new</em> biography.</p>');
        $this->getJson('/api/Agent/AgentsList')->assertExactJson([]);
        $this->getJson('/api/Agent/ManageAgents')->assertOk()->assertJsonPath('0.status', false);
        $this->postJson('/api/Agent/UpdateAgents', ['id' => $id, 'deleted' => true])->assertForbidden();
        $this->postJson('/api/Agent/CreateAgent')->assertForbidden();
        $this->postJson('/api/Product/UpdateProductDes')->assertForbidden();
        $this->postJson('/api/Product/DeleteProduct')->assertForbidden();
        $this->getJson('/api/User')->assertForbidden();
    }

    public function test_guests_receive_json_unauthorized_without_an_accept_header(): void
    {
        $this->post('/api/Account')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    private function admin(): User
    {
        return app(RealEstateUsers::class)->save([
            'username' => 'administrator',
            'email' => 'admin@example.test',
            'firstname' => 'Site',
            'lastname' => 'Administrator',
            'password' => 'Example-password',
        ], profile: ['usr01reg_role' => 'Admin']);
    }
}
