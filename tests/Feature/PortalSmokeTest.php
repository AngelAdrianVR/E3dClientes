<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DesignAuthorization;
use App\Models\Quote;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalSmokeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_client_can_log_in_with_client_number_or_id(): void
    {
        $branch = Branch::findOrFail(529);
        $originalPassword = $branch->password;

        $branch->update(['password' => Hash::make('portal-secret')]);

        $this->post(route('login'), [
            'id' => (string) $branch->id,
            'password' => 'portal-secret',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($branch->fresh());

        $branch->update(['password' => $originalPassword]);
    }

    public function test_client_can_log_in_with_the_client_number(): void
    {
        $branch = Branch::whereNotNull('client_number')->where('status', 'Cliente')->firstOrFail();
        $originalPassword = $branch->password;

        $branch->update(['password' => Hash::make('portal-secret')]);

        $this->post(route('login'), [
            'id' => $branch->client_number,
            'password' => 'portal-secret',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($branch->fresh());

        $branch->update(['password' => $originalPassword]);
    }

    public function test_quote_pages_render_for_the_authenticated_branch(): void
    {
        $branch = Branch::findOrFail(529);
        $quote = Quote::where('branch_id', $branch->id)
            ->where('is_active', true)
            ->whereNotNull('authorized_at')
            ->with('products')
            ->firstOrFail();

        $this->actingAs($branch)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Dashboard/Index'));

        $this->actingAs($branch)
            ->get(route('quotes.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Quote/Index'));

        $this->actingAs($branch)
            ->get(route('quotes.show', $quote->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Quote/SpanishTemplate')
                ->where('quote.id', $quote->id));
    }

    public function test_design_pages_render_for_the_authenticated_branch(): void
    {
        $design = DesignAuthorization::whereNotNull('branch_id')
            ->whereHas('designOrder')
            ->firstOrFail();

        $branch = Branch::findOrFail($design->branch_id);

        $this->actingAs($branch)
            ->get(route('designs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Design/Index'));

        $this->actingAs($branch)
            ->get(route('designs.show', $design->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Design/Show')
                ->where('design_authorization.id', $design->id));
    }

    public function test_catalog_pages_render_for_the_authenticated_branch(): void
    {
        $branch = Branch::findOrFail(529);

        $this->actingAs($branch)
            ->get(route('catalog-product-company.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('CatalogProductCompany/Index'));
    }

    public function test_customer_can_accept_a_quote_with_a_signature(): void
    {
        $branch = Branch::findOrFail(529);
        $quote = Quote::where('branch_id', $branch->id)
            ->where('is_active', true)
            ->whereNotNull('authorized_at')
            ->where('status', 'Esperando respuesta')
            ->with('products')
            ->firstOrFail();

        $approved = $quote->products->pluck('id')->all();

        $response = $this->actingAs($branch)->post(route('quotes.acepted', $quote->id), [
            '_method' => 'put',
            'approved_products' => $approved,
            'signature' => UploadedFile::fake()->createWithContent(
                'firma.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=')
            ),
        ], ['Accept' => 'application/json']);

        $response->assertOk();

        $this->assertSame('Aceptada', $quote->fresh()->status);
        $this->assertNotNull($quote->fresh()->customer_responded_at);
        $this->assertSame('Aprobado', $quote->products()->first()->customer_approval_status);

        $quote->fresh()->clearMediaCollection('signature');
    }

    public function test_customer_can_request_a_quote_from_the_catalog(): void
    {
        $branch = Branch::findOrFail(62);

        $response = $this->actingAs($branch)->post(route('quotes.store'), [
            'notes' => 'Prueba de solicitud',
            'items' => [
                ['product_id' => 2538, 'quantity' => 150],
            ],
        ]);

        $response->assertRedirect(route('catalog-product-company.index'));

        $quote = Quote::where('branch_id', $branch->id)->latest('id')->firstOrFail();

        $this->assertTrue((bool) $quote->created_by_customer);
        $this->assertSame('Esperando respuesta', $quote->status);
        $this->assertDatabaseHas('quote_products', [
            'quote_id' => $quote->id,
            'product_id' => 2538,
            'quantity' => 150,
        ]);
    }

    public function test_customer_can_reject_a_quote(): void
    {
        $branch = Branch::findOrFail(529);
        $quote = Quote::where('branch_id', $branch->id)
            ->where('is_active', true)
            ->where('status', 'Esperando respuesta')
            ->firstOrFail();

        $this->actingAs($branch)
            ->put(route('quotes.reject', $quote->id), [
                'rejection_reason' => 'El precio no es el acordado.',
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertSame('Rechazada', $quote->fresh()->status);
        $this->assertSame('El precio no es el acordado.', $quote->fresh()->rejection_reason);
    }

    public function test_customer_can_authorize_a_design_with_a_signature(): void
    {
        $design = DesignAuthorization::where('branch_id', 34)->firstOrFail();
        $branch = Branch::findOrFail($design->branch_id);

        $response = $this->actingAs($branch)->post(route('designs.acepted', $design->id), [
            '_method' => 'put',
            'signature' => UploadedFile::fake()->createWithContent(
                'firma.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=')
            ),
        ], ['Accept' => 'application/json']);

        $response->assertOk();

        $this->assertTrue($design->fresh()->is_accepted);
        $this->assertNotNull($design->fresh()->responded_at);

        $design->fresh()->clearMediaCollection('signature');
    }

    public function test_customer_cannot_accept_someone_elses_quote(): void
    {
        $quote = Quote::whereNotNull('branch_id')->firstOrFail();
        $branch = Branch::where('id', '!=', $quote->branch_id)->firstOrFail();

        $this->actingAs($branch)
            ->post(route('quotes.acepted', $quote->id), ['_method' => 'put'], ['Accept' => 'application/json'])
            ->assertForbidden();
    }
}
