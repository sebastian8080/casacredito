<?php

namespace App\Http\Controllers\Propertie;

use App\Http\Controllers\Controller;
use App\Traits\ResolvesPropertyImages;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PropertieController extends Controller
{
    use ResolvesPropertyImages;

    /**
     * HTTP client for the internal properties API.
     */
    private function propertiesApi(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.properties_api.url'), '/') . '/')
            ->withHeaders(['api-key' => (string) config('services.properties_api.key')])
            ->acceptJson()
            ->timeout(10);
    }

    public function showPropertiesPage(Request $request, $search = null)
    {

        $initialPage = $request->get('page', 1);

        $cleanedSearch = $search ? str_replace('-en-', '-', $search) : null;
        $searchTerms = $cleanedSearch ? explode('-', $cleanedSearch) : [];

        $propertyType = null;
        $operationType = null;
        $location = null;

        $propertyTypes = ['casas', 'departamentos', 'terrenos', 'quintas', 'haciendas'];
        $operationTypes = ['venta', 'renta', 'alquiler'];

        $twoWordProperties = ['casas comerciales', 'locales comerciales'];

        foreach ($twoWordProperties as $twoWordProperty) {
            if (str_contains((string) $cleanedSearch, str_replace(' ', '-', $twoWordProperty))) {
                $propertyType = $twoWordProperty;
                $cleanedSearch = str_replace(str_replace(' ', '-', $twoWordProperty), '', $cleanedSearch);
                break;
            }
        }

        $searchTerms = $cleanedSearch ? explode('-', $cleanedSearch) : [];

        foreach ($searchTerms as $term) {
            $lowerTerm = strtolower($term);
            if (!$propertyType && in_array($lowerTerm, $propertyTypes)) {
                $propertyType = $lowerTerm;
            } elseif (in_array($lowerTerm, $operationTypes)) {
                $operationType = $lowerTerm;
            } elseif (!empty($lowerTerm)) {
                $location = $location ? $location . ' ' . $term : $term;
            }
        }

        $queryParams = [
            'property_type' => $propertyType,
            'listing_title' => $operationType, // Cambiado a listingtypestatus
            'location_code' => $location,
            'page' => $initialPage,
        ];

        $response = $this->propertiesApi()->get('list-activated-properties', $queryParams);

        if ($response->successful()) {
            $properties = $response->json();
            return view('web.properties.index', compact('properties'));
        } else {
            abort(401, 'Unauthorized');
        }
    }

    public function getPropertieBySlug($slug)
    {
        $response_details = $this->propertiesApi()->get('get-details');
        $details = $response_details->json();

        $response = $this->propertiesApi()->get('get-property-by-slug/' . rawurlencode($slug));

        if ($response->status() !== 200 || $response->failed()) {
            return redirect()->route('web.properties')->with('error', 'Propiedad no encontrada (HTTP Error).');
        }

        $property = $response->json();

        if (isset($property['found']) && $property['found'] === false) {
            return redirect()->route('web.properties')->with('error', 'Propiedad no encontrada (API Flag).');
        }

        $images = isset($property['images'])
            ? collect(explode('|', $property['images']))
                ->filter()
                ->map(fn($img) => $this->resolveImageUrl(trim($img), null))
                ->values()
                ->all()
            : [];

        $listingType = data_get($property, 'listingtype');

        if (!$listingType) {
            return redirect()->route('web.properties')->with('error', 'La propiedad está incompleta.');
        }

        $response_type = $this->propertiesApi()->get('type-of-property/' . rawurlencode($listingType));

        $property_type = $response_type->json();

        $response_transaction = $this->propertiesApi()->get('transaction-property-type/' . rawurlencode((string) ($property['listingtypestatus'] ?? '')));

        $property_transaction = $response_transaction->json();

        $services = $this->getServices();
        $general_characteristics = $this->getGeneralCharacteristics();
        $environments = $this->getEnvironments();

        return view('web.properties.show', compact('property', 'images', 'property_type', 'property_transaction', 'details', 'services', 'general_characteristics', 'environments'));
    }

    public function getServices()
    {

        $response_services = $this->propertiesApi()->get('get-services');

        $services = $response_services->json();

        return $services;
    }

    public function getGeneralCharacteristics()
    {

        $response_general_characteristics = $this->propertiesApi()->get('get-general-characteristics');

        $general_characteristics = $response_general_characteristics->json();

        return $general_characteristics;
    }

    public function getEnvironments()
    {

        $response_environments = $this->propertiesApi()->get('get-environments');

        $environments = $response_environments->json();

        return $environments;
    }

    public function sendPropertyInquiry(Request $request)
    {
        // Validar los campos del formulario
        $request->validate([
            'fname' => 'required|string|max:255',
            'flastname' => 'required|string|max:255',
            'tlf' => 'required|numeric',
            'email' => 'required|email',
            'message' => 'required|string',
            'interest' => 'required|string',
        ]);

        // Recopilar los datos del formulario
        $fname = $request->input('fname');
        $flastname = $request->input('flastname');
        $tlf = $request->input('tlf');
        $email = $request->input('email');
        $message = $request->input('message');
        $interest = $request->input('interest');

        // Personalizar el contenido del correo
        $emailContent = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;'>
                <div style='background-color: #C61617; padding: 15px; text-align: center; border-radius: 10px 10px 0 0;'>
                    <h1 style='color: #ffffff; margin: 0;'>Consulta de Propiedad</h1>
                </div>
                <div style='padding: 20px; background-color: #f9f9f9; border-radius: 0 0 10px 10px;'>
                    <h2 style='color: #242B40;'>Detalles de la consulta:</h2>
                    <p style='color: #555;'><strong>Nombre:</strong> $fname $flastname</p>
                    <p style='color: #555;'><strong>Teléfono:</strong> $tlf</p>
                    <p style='color: #555;'><strong>Email:</strong> $email</p>
                    <p style='color: #555;'><strong>Interés en la propiedad (Código):</strong> $interest</p>
                    <p style='color: #555;'><strong>Mensaje:</strong> $message</p>
                    
                    <hr style='border: 1px solid #ddd; margin: 20px 0;'>

                    <p style='color: #999; text-align: center; font-size: 12px;'>
                        Este correo fue enviado desde un formulario de Grupo Housing. Contactarse lo antes posible con el cliente.
                    </p>
                </div>
            </div>
        ";

        $to = "info@casacredito.com";

        // Configurar el encabezado del correo
        $headers = "From: leads@casacredito.com\r\n";
        $headers .= "Reply-To: info@casacredito.com\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        mail('sebas31051999@gmail.com', 'Nueva consulta de propiedad', $emailContent, $headers);

        // Enviar el correo
        if (mail($to, 'Nueva consulta de propiedad', $emailContent, $headers)) {
            return back()->with('success', 'Su consulta ha sido enviada correctamente.');
        } else {
            return back()->with('error', 'Hubo un error al enviar su consulta. Intente nuevamente.');
        }
    }

    // Ejemplo de función para buscar el tipo de propiedad
    public function getPropertyTypeFromTitle($title)
    {
        // Datos de tipos de propiedades basados en la imagen
        $propertyTypes = [
            'casas' => '23',
            'departamentos' => '24',
            'casas comerciales' => '25',
            'terrenos' => '26',
            'quintas' => '29',
            'haciendas' => '30',
            'locales comerciales' => '32',
            'oficinas' => '35',
            'suites' => '36',
            'edificio' => '37',
            'colonial' => '38',
            'hotel' => '39',
            'en proyecto' => '40',
            'fábrica' => '41',
            'parqueadero' => '42',
            'bodega' => '43',
            'naves industriales' => '45'
        ];

        // Buscar el tipo de propiedad en el array
        return $propertyTypes[$title] ?? null;
    }
}
