<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\Propertie\PropertieController;
use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [WebController::class, 'home'])->name('web.home');
Route::get('/creditos', [WebController::class, 'creditos'])->name('web.creditos');
Route::get('/sobre-nosotros', [WebController::class, 'about'])->name('web.about');
Route::get('/avaluo-de-propiedad', [WebController::class, 'avaluo'])->name('web.avaluo');
Route::get('/tabla-de-amortizacion', [WebController::class, 'amortizacion'])->name('web.amortizacion');
Route::get('/contacto', [WebController::class, 'contacto'])->name('web.contacto');
Route::get('/thank', [WebController::class, 'thank'])->name('web.thank');

//POLITICAS DE PRIVACIDAD
Route::get('/politicas-de-privacidad', [WebController::class, 'politicas'])->name('web.politicas');

//CREDITOS
Route::get('/creditos-hipotecarios', [WebController::class, 'creditos_hipotecarios'])->name('web.creditos.hipoetacarios');
Route::get('/credito-vip', [WebController::class, 'vip'])->name('web.credito.vip');
Route::get('/creditos-de-consumo', [WebController::class, 'consumo'])->name('web.credito.consumo');
Route::get('creditos-de-construccion', [WebController::class, 'construccion'])->name('web.credito.construccion');
Route::get('/creditos-de-consumo-hipotecario', [WebController::class, 'consumo_hipotecario'])->name('web.credito.consumo.hipotecario');
Route::get('/microcreditos', [WebController::class, 'microcreditos'])->name('web.microcreditos');

//PROPIEDADES DE GRUPO HOUSING
Route::get('/propiedades/{search?}', [PropertieController::class, 'showPropertiesPage'])->name('web.properties');
Route::get('/propiedades-buscar', [ApiController::class, 'listActivatedProperties'])
    ->middleware('throttle:60,1')
    ->name('web.properties.search'); //BUSQUEDA PUBLICA (AJAX) SIN EXPONER LA API KEY
Route::get('/propiedad/{slug}', [PropertieController::class, 'getPropertieBySlug'])->name('web.property.by.slug');
Route::post('/send-property-inquiry', [PropertieController::class, 'sendPropertyInquiry'])->middleware('throttle:leads')->name('send.property.inquiry'); //ENVIO DE LEAD POR CORREO

//NOTARIA USA
Route::get('/notaria-estados-unidos', [WebController::class, 'showNotaryPage'])->name('web.notaria');

//BLOG
Route::get('/blog', [WebController::class, 'blog'])->name('web.blog');
Route::get('/blog/{slug}', [WebController::class, 'showArticle'])->name('web.article');

Route::get('/politicas-de-privacidad', [WebController::class, 'politicas'])->name('web.politicas');
Route::get('/terminos-y-condiciones', [WebController::class, 'terminos'])->name('web.terminos');

Route::get('/getcities/{idState}', [WebController::class, 'getcities'])->name('getcities');
Route::post('/sendlead', [WebController::class, 'sendlead'])->middleware('throttle:leads')->name('sendlead');
Route::post('/sendleadpost', [WebController::class, 'sendLeadFromPost'])->middleware('throttle:leads')->name('sendlead.post'); //RUTA PARA ENVIAR LA INFORMACION DEL FORMULARIO QUE SE ENCUENTRA EN LOS ARTICULOS

Route::prefix('en')->name('en.')->group(function () {
    Route::get('/privacy-policy',    [WebController::class, 'privacyPolicy'])->name('privacy');
    Route::get('/terms-conditions',  [WebController::class, 'termsConditions'])->name('terms');
});

Auth::routes(['register' => false]);


Route::middleware(['auth'])->prefix('home')->group(function () {

    Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

    //BLOG
    Route::get('/blog', [App\Http\Controllers\ArticleController::class, 'index'])->name('home.blog');
    Route::get('/blog/create', [App\Http\Controllers\ArticleController::class, 'create'])->name('home.blog.create');
    Route::post('/blog/store', [App\Http\Controllers\ArticleController::class, 'store'])->name('home.blog.store');
    Route::get('/blog/edit/{article}', [\App\Http\Controllers\ArticleController::class, 'edit'])->name('home.blog.edit');
    Route::post('/blog/edit/update/{article}', [\App\Http\Controllers\ArticleController::class, 'update'])->name('home.blog.update');
});
