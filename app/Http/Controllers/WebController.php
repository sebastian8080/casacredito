<?php

namespace App\Http\Controllers;

use App\Models\Admin\Blog\Article;
use App\Models\Property;
use App\Services\LeadMailer;
use App\Services\RecaptchaVerifier;
use App\Traits\ResolvesPropertyImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WebController extends Controller
{
    use ResolvesPropertyImages;

    public function home()
    {
        $mobile = $this->isMobile();

        $states = DB::table('info_states')->where('country_id', 63)->get();

        $properties = Property::where('status', 1)->with('listingType')->orderBy('id', 'desc')->take(12)->get();

        $properties->each(function ($property) {
            if (!empty($property->images)) {
                $property->images = $this->resolveFirstPropertyImage($property->images);
            }
        });

        return view('web.home', compact('properties', 'states', 'mobile'));
    }

    public function creditos()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.creditos', compact('states'));
    }

    public function about()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.nosotros', compact('states'));
    }

    public function avaluo()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.avaluo', compact('states'));
    }

    public function creditos_hipotecarios()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.credit_h', compact('states'));
    }

    public function vip()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.vip', compact('states'));
    }

    public function consumo()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.consumo', compact('states'));
    }

    public function construccion()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.construccion', compact('states'));
    }

    public function consumo_hipotecario()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.consumo-hipotecario', compact('states'));
    }

    public function microcreditos()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.microcreditos', compact('states'));
    }

    public function amortizacion()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.amortizacion', compact('states'));
    }

    public function contacto()
    {

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.contacto', compact('states'));
    }

    public function thank()
    {
        return view('web.thank');
    }

    public function blog()
    {

        $articles = Article::where('status', 1)->get();

        return view('web.blog', compact('articles'));
    }

    public function showArticle($slug)
    {

        // Drafts are only visible to logged-in editors.
        $article = Article::where('slug', $slug)
            ->when(! auth()->check(), function ($query) {
                $query->where('status', 1);
            })
            ->firstOrFail();

        $states = DB::table('info_states')->where('country_id', 63)->get();

        return view('web.article', compact('article', 'states'));
    }

    public function getcities($idState)
    {
        $cities = DB::table('info_cities')->where('state_id', $idState)->get();
        return response()->json($cities);
    }

    public function sendlead(Request $request, RecaptchaVerifier $recaptcha, LeadMailer $mailer)
    {
        $data = $request->validate($this->leadRules());

        $fields = [
            'Nombre' => trim(($data['name'] ?? '') . ' ' . ($data['lastname'] ?? '')),
            'Teléfono' => $data['phone'] ?? null,
            'Email' => $data['email'] ?? null,
            'Ubicación' => trim(($data['state'] ?? '') . ' ' . ($data['city'] ?? '')),
        ];

        if (! empty($data['type']) && ! empty($data['mount'])) {
            $fields['Tipo de crédito'] = $data['type'];
            $fields['Monto'] = '$' . $data['mount'];
        } elseif (! empty($data['type_propertie'])) {
            $fields['Tipo de propiedad'] = $data['type_propertie'];
            $fields['Servicio'] = 'Avalúo de Propiedad';
        }

        $fields['Mensaje'] = $data['message'] ?? null;
        $fields['Fuente'] = 'Website';

        $mailer->send(
            'Lead Casa Credito: ' . ($data['name'] ?? ''),
            'Nuevo Lead Créditos',
            $fields,
            $recaptcha->passes($request->input('g-recaptcha-response'), $request->ip())
        );

        return redirect()->route('web.thank');
    }

    public function sendLeadFromPost(Request $request, RecaptchaVerifier $recaptcha, LeadMailer $mailer)
    {
        $data = $request->validate($this->leadRules() + [
            'service' => 'nullable|string|max:255',
            'article_title' => 'nullable|string|max:255',
        ]);

        $mailer->send(
            'Lead Casa Credito: ' . ($data['name'] ?? ''),
            'Nuevo Lead Créditos',
            [
                'Nombre' => trim(($data['name'] ?? '') . ' ' . ($data['lastname'] ?? '')),
                'Teléfono' => $data['phone'] ?? null,
                'Email' => $data['email'] ?? null,
                'Ubicación' => trim(($data['state'] ?? '') . ' ' . ($data['city'] ?? '')),
                'Servicio' => $data['service'] ?? null,
                'Monto' => isset($data['mount']) ? '$' . $data['mount'] : null,
                'Mensaje' => $data['message'] ?? null,
                'Fuente' => 'Website - Artículo: ' . ($data['article_title'] ?? ''),
            ],
            $recaptcha->passes($request->input('g-recaptcha-response'), $request->ip())
        );

        return redirect()->route('web.thank');
    }

    /**
     * Lenient on purpose: the forms have no error display, so a strict rule
     * would silently drop real leads. The limits only stop abuse.
     */
    private function leadRules(): array
    {
        return [
            'name' => 'nullable|string|max:100',
            'lastname' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|string|max:150',
            'state' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'type' => 'nullable|string|max:100',
            'mount' => 'nullable|string|max:30',
            'type_propertie' => 'nullable|string|max:100',
            'message' => 'nullable|string|max:5000',
        ];
    }

    public function isMobile()
    {
        return Str::contains(strtolower((string) request()->userAgent()), 'mobile');
    }

    public function politicas()
    {
        return view('web.politicas');
    }

    public function terminos()
    {
        return view('web.terminos');
    }

    public function privacyPolicy()
    {
        return view('web.en.privacy-policy');
    }

    public function termsConditions()
    {
        return view('web.en.terms-conditions');
    }

    public function showNotaryPage()
    {
        return view('web.notaria.index');
    }
}
