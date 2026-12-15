<?php

namespace Tests\Feature;

use App\Services\LeadMailer;
use App\Services\RecaptchaVerifier;
use Mockery;
use Tests\TestCase;

class LeadFormsTest extends TestCase
{
    private function recaptchaReturns(bool $isHuman): void
    {
        $this->mock(RecaptchaVerifier::class)->shouldReceive('passes')->andReturn($isHuman);
    }

    public function test_credit_lead_is_sent_and_user_is_redirected_to_thank_you_page(): void
    {
        $this->recaptchaReturns(true);
        $this->mock(LeadMailer::class)->shouldReceive('send')->once()->with(
            'Lead Casa Credito: Ana',
            'Nuevo Lead Créditos',
            Mockery::on(function (array $fields) {
                return $fields['Nombre'] === 'Ana Pérez'
                    && $fields['Tipo de crédito'] === 'Hipotecario'
                    && $fields['Monto'] === '$50000'
                    && $fields['Ubicación'] === 'Azuay Cuenca';
            }),
            true
        )->andReturn(true);

        $this->post('/sendlead', [
            'name' => 'Ana',
            'lastname' => 'Pérez',
            'phone' => '0999999999',
            'email' => 'ana@example.com',
            'state' => 'Azuay',
            'city' => 'Cuenca',
            'type' => 'Hipotecario',
            'mount' => '50000',
            'message' => 'Hola',
            'g-recaptcha-response' => 'token',
        ])->assertRedirect(route('web.thank'));
    }

    public function test_appraisal_lead_includes_property_type(): void
    {
        $this->recaptchaReturns(true);
        $this->mock(LeadMailer::class)->shouldReceive('send')->once()->with(
            Mockery::any(),
            Mockery::any(),
            Mockery::on(function (array $fields) {
                return $fields['Tipo de propiedad'] === 'Casa'
                    && $fields['Servicio'] === 'Avalúo de Propiedad';
            }),
            true
        )->andReturn(true);

        $this->post('/sendlead', ['name' => 'Ana', 'type_propertie' => 'Casa'])
            ->assertRedirect(route('web.thank'));
    }

    public function test_lead_failing_recaptcha_is_flagged_as_bot(): void
    {
        $this->recaptchaReturns(false);
        $this->mock(LeadMailer::class)->shouldReceive('send')->once()
            ->with(Mockery::any(), Mockery::any(), Mockery::any(), false)
            ->andReturn(true);

        $this->post('/sendlead', ['name' => 'Bot'])->assertRedirect(route('web.thank'));
    }

    public function test_article_lead_includes_article_title(): void
    {
        $this->recaptchaReturns(true);
        $this->mock(LeadMailer::class)->shouldReceive('send')->once()->with(
            Mockery::any(),
            Mockery::any(),
            Mockery::on(function (array $fields) {
                return $fields['Fuente'] === 'Website - Artículo: Cómo pedir un crédito'
                    && $fields['Servicio'] === 'Consumo';
            }),
            true
        )->andReturn(true);

        $this->post('/sendleadpost', [
            'name' => 'Ana',
            'service' => 'Consumo',
            'article_title' => 'Cómo pedir un crédito',
        ])->assertRedirect(route('web.thank'));
    }

    public function test_oversized_input_is_rejected(): void
    {
        $this->recaptchaReturns(true);
        $this->mock(LeadMailer::class)->shouldNotReceive('send');

        $this->post('/sendlead', ['name' => str_repeat('a', 500)])->assertSessionHasErrors('name');
    }

    public function test_property_inquiry_is_sent_with_recaptcha_check(): void
    {
        $this->recaptchaReturns(true);
        $this->mock(LeadMailer::class)->shouldReceive('send')->once()->with(
            'Nueva consulta de propiedad: 1001',
            'Consulta de Propiedad',
            Mockery::on(function (array $fields) {
                return $fields['Nombre'] === 'Ana Pérez' && $fields['Interés en la propiedad (Código)'] === '1001';
            }),
            true
        )->andReturn(true);

        $this->from('/propiedad/casa')->post('/send-property-inquiry', $this->validInquiry())
            ->assertRedirect('/propiedad/casa')
            ->assertSessionHas('success');
    }

    public function test_property_inquiry_reports_delivery_failure(): void
    {
        $this->recaptchaReturns(true);
        $this->mock(LeadMailer::class)->shouldReceive('send')->once()->andReturn(false);

        $this->from('/propiedad/casa')->post('/send-property-inquiry', $this->validInquiry())
            ->assertSessionHas('error');
    }

    public function test_property_inquiry_requires_valid_data(): void
    {
        $this->mock(LeadMailer::class)->shouldNotReceive('send');

        $this->post('/send-property-inquiry', ['email' => 'not-an-email'])
            ->assertSessionHasErrors(['fname', 'flastname', 'tlf', 'email', 'message', 'interest']);
    }

    public function test_lead_endpoints_are_rate_limited(): void
    {
        $this->recaptchaReturns(true);
        $this->mock(LeadMailer::class)->shouldReceive('send')->andReturn(true);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/sendlead', ['name' => 'Ana'])->assertRedirect();
        }

        $this->post('/sendlead', ['name' => 'Ana'])->assertStatus(429);
    }

    private function validInquiry(): array
    {
        return [
            'fname' => 'Ana',
            'flastname' => 'Pérez',
            'tlf' => '0999999999',
            'email' => 'ana@example.com',
            'message' => 'Me interesa',
            'interest' => '1001',
            'g-recaptcha-response' => 'token',
        ];
    }
}
