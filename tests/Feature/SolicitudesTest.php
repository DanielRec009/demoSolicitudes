<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Contacto;
use App\Models\Solicitud;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SolicitudesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \App\Services\ClasificadorIA::reiniciar();
        config([
            'services.ia.proveedor' => 'reglas',
            'services.anthropic.key' => null,
            'services.gemini.key' => null,
            'services.demo_api.token' => null,
        ]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_el_panel_carga_con_las_solicitudes_de_ejemplo(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Bandeja de solicitudes')
            ->assertSee('Roberto Castillo');
    }

    public function test_el_formulario_crea_contacto_y_solicitud_clasificada(): void
    {
        $this->post('/solicitudes', [
            'nombre' => 'Luis Ramos',
            'email' => 'luis@example.com',
            'mensaje' => 'Quiero ser voluntario los fines de semana, ¿cómo me inscribo?',
        ])->assertRedirect();

        $solicitud = Solicitud::latest('id')->first();

        $this->assertSame('voluntariado', $solicitud->area->slug);
        $this->assertSame('voluntario', $solicitud->contacto->tipo);
        $this->assertNotEmpty($solicitud->borrador_respuesta);
    }

    public function test_una_queja_queda_con_prioridad_alta(): void
    {
        $roberto = Contacto::where('email', 'rcastillo@example.com')->first();

        $this->assertSame('alta', $roberto->solicitudes->first()->prioridad);
        $this->assertSame('negativo', $roberto->solicitudes->first()->sentimiento);
    }

    public function test_la_api_recibe_y_devuelve_el_analisis(): void
    {
        $this->postJson('/api/solicitudes', [
            'nombre' => 'Empresa Demo',
            'email' => 'rse@example.com',
            'mensaje' => 'Somos una empresa y buscamos un convenio de responsabilidad social.',
            'canal' => 'correo',
        ])
            ->assertCreated()
            ->assertJsonPath('data.area', 'Alianzas')
            ->assertJsonPath('data.procesado_por', 'reglas');
    }

    public function test_usa_la_respuesta_de_claude_cuando_hay_clave(): void
    {
        config(['services.ia.proveedor' => 'anthropic', 'services.anthropic.key' => 'clave-de-prueba']);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'area' => 'donaciones',
                        'tipo_contacto' => 'donante',
                        'prioridad' => 'alta',
                        'sentimiento' => 'positivo',
                        'resumen' => 'Quiere donar $1,000 este mes.',
                        'datos' => ['monto' => '$1,000', 'otras_solicitudes' => []],
                        'borrador_respuesta' => 'Hola Sofía, ¡gracias!',
                    ]),
                ]],
            ]),
        ]);

        $this->postJson('/api/solicitudes', [
            'nombre' => 'Sofía Díaz',
            'email' => 'sofia@example.com',
            'mensaje' => 'Hola, quiero hacer un aporte importante este mes para el programa.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.procesado_por', 'ia')
            ->assertJsonPath('data.area', 'Donaciones')
            ->assertJsonPath('data.datos_extraidos.monto', '$1,000');
    }

    public function test_usa_gemini_cuando_esta_configurado(): void
    {
        config(['services.ia.proveedor' => 'gemini', 'services.gemini.key' => 'clave-de-prueba']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode([
                    'area' => 'voluntariado',
                    'tipo_contacto' => 'voluntario',
                    'prioridad' => 'media',
                    'sentimiento' => 'positivo',
                    'resumen' => 'Quiere ser voluntaria en la jornada médica.',
                    'datos' => ['telefono' => '7788-1122'],
                    'borrador_respuesta' => 'Hola Gaby, ¡gracias!',
                ])]]]]],
            ]),
        ]);

        $this->postJson('/api/solicitudes', [
            'nombre' => 'Gaby',
            'email' => 'gaby@example.com',
            'mensaje' => 'Me gustaría ayudar en la próxima jornada médica.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.procesado_por', 'ia')
            ->assertJsonPath('data.area', 'Voluntariado')
            ->assertJsonPath('data.datos_extraidos.telefono', '7788-1122');
    }

    public function test_ollama_local_responde_en_json(): void
    {
        config(['services.ia.proveedor' => 'ollama']);

        Http::fake([
            'localhost:11434/*' => Http::response([
                'message' => ['content' => json_encode([
                    'area' => 'alianzas',
                    'tipo_contacto' => 'aliado',
                    'prioridad' => 'media',
                    'sentimiento' => 'neutral',
                    'resumen' => 'Empresa interesada en convenio.',
                    'borrador_respuesta' => 'Estimados, gracias.',
                ])],
            ]),
        ]);

        $this->postJson('/api/solicitudes', [
            'nombre' => 'Empresa',
            'email' => 'empresa@example.com',
            'mensaje' => 'Queremos firmar un convenio con ustedes.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.area', 'Alianzas')
            ->assertJsonPath('data.procesado_por', 'ia');
    }

    public function test_si_la_ia_falla_usa_las_reglas(): void
    {
        config(['services.ia.proveedor' => 'gemini', 'services.gemini.key' => 'clave-de-prueba']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response('error', 500)]);

        $this->postJson('/api/solicitudes', [
            'nombre' => 'Pedro',
            'email' => 'pedro@example.com',
            'mensaje' => 'Necesito información sobre la beca escolar para mi familia.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.procesado_por', 'reglas');
    }

    public function test_responder_marca_la_solicitud_como_respondida(): void
    {
        $solicitud = Solicitud::where('estado', 'nueva')->first();

        $this->post(route('solicitudes.responder', $solicitud), [
            'borrador_respuesta' => 'Hola, gracias por escribir.',
        ])->assertRedirect('/');

        $this->assertSame('respondida', $solicitud->fresh()->estado);
        $this->assertNotNull($solicitud->fresh()->respondida_at);
    }

    public function test_un_contacto_repetido_no_se_duplica(): void
    {
        $antes = Contacto::count();

        $this->postJson('/api/solicitudes', [
            'nombre' => 'María José Rivas',
            'email' => 'MariaJose.Rivas@example.com',
            'mensaje' => 'Ya hice la transferencia de la donación, ¿me confirman?',
        ])->assertCreated();

        $this->assertSame($antes, Contacto::count());
        $this->assertSame(2, Contacto::where('email', 'mariajose.rivas@example.com')->first()->solicitudes()->count());
    }

    public function test_hay_cinco_areas(): void
    {
        $this->assertSame(5, Area::count());
    }
}
