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
            'Details' => '<p><strong>Property details</strong></p>',
            'ThumbnailImg' => $upload,
            'ProductFiles' => ['ImgFile' => [$upload]],
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('status', true);

        $result = $this->postJson('/api/Product/FilterProductList', ['RoomCount' => 0, 'MinPrice' => 400])
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.productName', 'House')
            ->assertJsonPath('0.images.0.name', 'house.png')->json('0');
        $this->get('/'.$result['images'][0]['filePath'])->assertOk();
        Storage::disk('legacy_media')->assertExists($result['thumbnailImgPath']);
        $this->assertSame('<p><strong>Property details</strong></p>', $result['details']);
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

    public function test_property_text_that_exceeds_mysql_storage_is_rejected_on_create_and_edit(): void
    {
        $this->withToken($this->admin()->createToken('test')->plainTextToken);
        $payload = ['ProductName' => 'House', 'ProductCode' => 'H001'];
        $oversized = '<p>'.str_repeat('🏠', 17000).'</p>';

        $this->postJson('/api/Product/CreateProduct', $payload + ['Details' => $oversized])
            ->assertUnprocessable()->assertJsonValidationErrors('details');
        $this->getJson('/api/Product/ProductList')->assertExactJson([]);

        $this->postJson('/api/Product/CreateProduct', $payload + ['Details' => '<p>Original</p>'])->assertOk();
        $id = $this->getJson('/api/Product/ProductList')->json('0.id');
        $this->postJson('/api/Product/UpdateProductDes', ['id' => $id, 'Description' => $oversized])
            ->assertUnprocessable()->assertJsonValidationErrors('description');
        $this->getJson('/api/Product/UpdateProduct?id='.$id)->assertOk()
            ->assertJsonPath('details', '<p>Original</p>')->assertJsonPath('description', '');
    }

    public function test_admin_can_create_edit_and_delete_agent_and_carousel_records(): void
    {
        Storage::fake('legacy_media');
        $this->withToken($this->admin()->createToken('test')->plainTextToken);
        $image = UploadedFile::fake()->image('photo.png');

        $this->post('/api/Agent/CreateAgent', [
            'AgentCode' => '010', 'AgentName' => 'Test Agent', 'ImgFile' => $image,
        ], ['Accept' => 'application/json'])->assertOk();
        $id = $this->getJson('/api/Agent/ManageAgents')->json('0.id');
        $agent = $this->getJson('/api/Agent/UpdateAgents?id='.$id)->assertOk()->assertJsonPath('canDelete', true)->json();
        Storage::disk('legacy_media')->assertExists($agent['agentImgPath']);
        $this->postJson('/api/Agent/UpdateAgents', ['id' => $id, 'Designation' => 'Changed'])
            ->assertOk()->assertJsonPath('data.designation', 'Changed');
        $this->postJson('/api/Agent/UpdateAgents', ['id' => $id, 'deleted' => true])->assertOk();
        $this->getJson('/api/Agent/ManageAgents')->assertExactJson([]);

        $this->post('/api/Caruosel/UploadCaruoselImage', [
            'caruoselDetailsVM' => [['caruoselTitle' => 'Test slide', 'imgFile' => $image]],
        ], ['Accept' => 'application/json'])->assertOk();
        $slide = $this->getJson('/api/Caruosel/CaruoselList')->assertJsonPath('0.caruoselTitle', 'Test slide')->json('0');
        Storage::disk('legacy_media')->assertExists($slide['imagePath']);
        $this->postJson('/api/Caruosel/CaruoselInfoUpdate', ['id' => $slide['id'], 'deleted' => true])->assertOk();
        $this->getJson('/api/Caruosel/CaruoselList')->assertExactJson([]);
    }

    public function test_admin_can_edit_and_remove_both_category_types(): void
    {
        $this->withToken($this->admin()->createToken('test')->plainTextToken);
        $this->postJson('/api/MenuCategory/CreateMenuCategory', ['CategoryCode' => 'C', 'CategoryName' => 'Original'])->assertOk();
        $category = $this->getJson('/api/MenuCategory/CategoryList')->json('0.id');
        $this->getJson('/api/MenuCategory/UpdateMenuCategory?id='.$category)->assertOk();
        $this->postJson('/api/MenuCategory/UpdateMenuCategory', ['id' => $category, 'CategoryName' => 'Changed'])
            ->assertOk()->assertJsonPath('data.categoryTitle', 'Changed');

        $this->postJson('/api/MenuSubCategory/CreateSubMenuCategory', [
            'CategoryId' => $category, 'SubCategoryCode' => 'S', 'SubCategoryName' => 'Original',
        ])->assertOk();
        $subcategory = $this->getJson('/api/MenuSubCategory/SubCategoryList')->json('0.id');
        $this->getJson('/api/MenuSubCategory/UpdateSubMenuCategory?id='.$subcategory)->assertOk();
        $this->postJson('/api/MenuSubCategory/UpdateSubCategory', ['id' => $subcategory, 'SubCategoryName' => 'Changed'])
            ->assertOk()->assertJsonPath('data.subCategoryTitle', 'Changed');
        $this->postJson('/api/MenuSubCategory/UpdateSubCategory', ['id' => $subcategory, 'deleted' => true])->assertOk();
        $this->postJson('/api/MenuCategory/UpdateMenuCategory', ['id' => $category, 'deleted' => true])->assertOk();
        $this->getJson('/api/MenuSubCategory/SubCategoryList')->assertExactJson([]);
        $this->getJson('/api/MenuCategory/CategoryList')->assertExactJson([]);
    }

    public function test_admin_can_edit_and_delete_submitted_leads_and_applications(): void
    {
        $this->postJson('/api/Lead/CreateLead', ['FirstName' => 'Test lead'])->assertOk();
        $this->postJson('/api/ApplicationForm/FormSubmit', ['FirstName' => 'Test applicant'])->assertOk();
        $this->withToken($this->admin()->createToken('test')->plainTextToken);

        $lead = $this->getJson('/api/Lead/leadList')->assertOk()->json('0.id');
        $this->getJson('/api/Lead/UpdateLead?id='.$lead)->assertOk();
        $this->postJson('/api/Lead/UpdateLead', ['id' => $lead, 'status' => false])
            ->assertOk()->assertJsonPath('data.status', false);
        $this->postJson('/api/Lead/UpdateLead', ['id' => $lead, 'deleted' => true])->assertOk();
        $this->getJson('/api/Lead/leadList')->assertExactJson([]);

        $application = $this->getJson('/api/ApplicationForm/ApplicationFormList')->assertOk()->json('0.id');
        $this->getJson('/api/ApplicationForm/UpdateApplicationForm?id='.$application)->assertOk();
        $this->postJson('/api/ApplicationForm/UpdateApplicationForm', ['id' => $application, 'Description' => 'Reviewed'])
            ->assertOk()->assertJsonPath('data.description', 'Reviewed');
        $this->postJson('/api/ApplicationForm/UpdateApplicationForm', ['id' => $application, 'deleted' => true])->assertOk();
        $this->getJson('/api/ApplicationForm/ApplicationFormList')->assertExactJson([]);
    }

    public function test_admin_can_register_edit_and_delete_an_account(): void
    {
        $admin = $this->admin();
        $this->withToken($admin->createToken('test')->plainTextToken);
        $details = [
            'UserName' => 'listinguser', 'Email' => 'listinguser@example.test',
            'FirstName' => 'Original', 'LastName' => 'Name',
        ];
        $this->postJson('/api/Account', $details + [
            'Password' => 'Example-password', 'ConfirmPassword' => 'Example-password',
            'Occupation' => 'Agent', 'Post' => 'Staff', 'Address' => 'Example address',
            'ContactNo' => '0123456789', 'RegRoles' => 'ListingEditor',
        ])->assertOk();
        $id = User::query()->where('UserName', 'listinguser')->firstOrFail()->getKey();
        $this->getJson('/api/User/'.$id)->assertOk()->assertJsonPath('firstName', 'Original');
        $this->putJson('/api/User/'.$id, array_replace($details, ['FirstName' => 'Changed']))
            ->assertOk()->assertJsonPath('firstName', 'Changed');
        $this->deleteJson('/api/User/'.$id)->assertOk();
        $this->getJson('/api/User/'.$id)->assertNotFound();
    }

    public function test_validation_returns_actionable_messages_with_legacy_field_keys(): void
    {
        $this->postJson('/api/Lead/CreateLead', ['Email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.firstname.0', 'Enter first name.')
            ->assertJsonPath('errors.email.0', 'Enter a valid email address, such as name@example.com.');
        $this->postJson('/api/ApplicationForm/FormSubmit', [])
            ->assertUnprocessable()->assertJsonValidationErrors('firstname');
        $this->postJson('/api/Login/reset-password', [
            'Email' => 'customer@example.test',
            'GeneratedOtpCode' => '123',
            'NewPassword' => 'Example-password',
            'ConfirmPassword' => 'Different-password',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.generatedotpcode.0', 'Enter the six-digit code from your reset email.')
            ->assertJsonPath('errors.confirmpassword.0', 'The passwords do not match. Re-enter the same password.');

        $this->withToken($this->admin()->createToken('test')->plainTextToken);
        $invalid = $this->post('/api/Product/CreateProduct', [
            'ProductCode' => 'H001',
            'Price' => '1,000',
            'RoomCount' => '1.5',
            'ProductFiles' => ['ImgFile' => [UploadedFile::fake()->create('note.txt')]],
        ], ['Accept' => 'application/json'])->assertUnprocessable()
            ->assertJsonPath('errors.productname.0', 'Enter property name.')
            ->assertJsonPath('errors.price.0', 'Enter a number for price, without currency symbols or commas.')
            ->assertJsonPath('errors.roomcount.0', 'Enter the room count as a whole number, such as 3.')
            ->assertJsonValidationErrors(['productfiles.imgfile.0']);
        $this->assertSame(['Choose a JPEG or PNG file for gallery photo #1.'], $invalid->json('errors')['productfiles.imgfile.0']);

        $this->postJson('/api/Product/CreateProduct', [
            'ProductName' => 'House',
            'ProductCode' => 'H001',
            'Area' => -10,
            'ParkingCount' => 2147483648,
        ])->assertUnprocessable()->assertJsonValidationErrors(['area', 'parkingcount']);
        $this->getJson('/api/Product/ProductList')->assertExactJson([]);
    }

    public function test_attachments_support_authenticated_cross_origin_requests(): void
    {
        $origin = 'https://meroreal-estate-admin-panel.vercel.app';
        $path = 'ApplicationFormFiles/2026/04/fixture.jpg';
        Storage::fake('legacy_media')->put($path, 'fixture');

        $this->options('/'.$path, [], [
            'Origin' => $origin,
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'authorization',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Headers', 'authorization');

        $this->getJson('/'.$path, ['Origin' => $origin])->assertUnauthorized();
        $this->withToken($this->admin()->createToken('test')->plainTextToken);
        $response = $this->get('/'.$path, ['Origin' => $origin])
            ->assertOk()->assertHeader('Access-Control-Allow-Origin', '*');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get('/ApplicationFormFiles/2026/04/missing.jpg', ['Origin' => $origin])->assertNotFound();
    }

    public function test_admin_can_manage_all_three_call_statuses(): void
    {
        $this->postJson('/api/Lead/CreateLead', ['FirstName' => 'Fixture', 'callStatus' => 'called'])->assertOk();
        $this->withToken($this->admin()->createToken('test')->plainTextToken);
        $lead = $this->getJson('/api/Lead/leadList')->assertJsonPath('0.callStatus', 'not_called')->json('0.id');
        foreach (['called' => false, 'pending' => true, 'not_called' => true] as $callStatus => $legacy) {
            $this->postJson('/api/Lead/UpdateLead', ['id' => $lead, 'callStatus' => $callStatus])
                ->assertOk()->assertJsonPath('data.callStatus', $callStatus)->assertJsonPath('data.status', $legacy);
        }
        $this->postJson('/api/Lead/UpdateLead', ['id' => $lead, 'callStatus' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('callstatus');
        $this->getJson('/api/Lead/UpdateLead?id='.$lead)->assertJsonPath('callStatus', 'not_called');
        $this->postJson('/api/Lead/UpdateLead', ['id' => $lead, 'status' => false])
            ->assertOk()->assertJsonPath('data.callStatus', 'called');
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
