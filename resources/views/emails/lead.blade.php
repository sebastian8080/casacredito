{{-- Lead notification e-mail. All values are escaped by Blade. --}}
<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;">
    <div style="background-color: #C61617; padding: 15px; text-align: center; border-radius: 10px 10px 0 0;">
        <h1 style="color: #ffffff; margin: 0; font-size: 20px;">{{ $title }}</h1>
    </div>
    <div style="padding: 20px; background-color: #f9f9f9; border-radius: 0 0 10px 10px;">
        @unless ($isHuman)
            <p style="color: #C61617;"><strong>Posible bot:</strong> la verificación de reCAPTCHA no fue superada.</p>
        @endunless
        @foreach ($fields as $label => $value)
            @if (filled($value))
                <p style="color: #555; margin: 6px 0;"><strong>{{ $label }}:</strong> {!! nl2br(e($value)) !!}</p>
            @endif
        @endforeach
        <hr style="border: 1px solid #ddd; margin: 20px 0;">
        <p style="color: #999; text-align: center; font-size: 12px;">Enviado desde el sitio web de Casa Crédito.</p>
    </div>
</div>
