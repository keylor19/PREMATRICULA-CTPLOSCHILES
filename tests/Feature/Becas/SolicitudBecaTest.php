<?php

namespace Tests\Feature\Becas;

use App\Models\Estudiante;
use App\Models\Modalidad;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\Seccion;
use App\Models\SeccionTaller;
use App\Models\SolicitudBeca;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Formularios de beca (transporte y comedor): acceso por permiso, carga
 * automática desde la matrícula por cédula y una sola solicitud por
 * estudiante/tipo/período (Becas\BecaController).
 */
class SolicitudBecaTest extends TestCase
{
    use RefreshDatabase;

    private function prepararEscenario(): array
    {
        $modalidad = Modalidad::create(['nombre' => 'Diurna', 'activa' => true]);
        $periodo = Periodo::create([
            'anio' => now()->year, 'nombre' => 'Matrícula ' . now()->year,
            'fecha_inicio' => now()->subDay()->toDateString(),
            'fecha_fin' => now()->addDay()->toDateString(),
            'activo' => true,
        ]);
        $nivel = Nivel::create([
            'numero' => '10', 'nombre' => '10° año', 'seccion_inicio' => 1, 'seccion_fin' => 1,
            'activo' => true, 'modalidad_id' => $modalidad->id, 'periodo_id' => $periodo->id,
        ]);
        $seccion = Seccion::create(['nivel_id' => $nivel->id, 'nombre' => '10-1', 'numero' => 1, 'activa' => true]);
        SeccionTaller::create(['seccion_id' => $seccion->id, 'grupo' => 'A', 'nombre' => 'Contabilidad', 'capacidad' => 40]);

        $docente = User::factory()->docente()->create();
        $encargadoBecas = User::factory()->docente()->create();
        $encargadoBecas->acceso_becas = true;
        $encargadoBecas->save();

        $estudiante = Estudiante::create([
            'nombre' => 'Juan', 'apellido' => 'Pérez Rojas', 'cedula' => '111111111',
            'fecha_nacimiento' => '2010-01-01', 'genero' => 'Masculino', 'nacionalidad' => 'Costarricense',
            'telefono' => '87777777',
            'direccion' => 'Alajuela, Los Chiles, Caño Negro, Barrio Centro',
        ]);
        $tutor = Tutor::create([
            'user_id' => $docente->id, 'nombre_completo' => 'María José Rojas Solís', 'relacion' => 'Madre',
            'cedula' => '222222222', 'telefono_principal' => '88888888', 'email' => 'madre@example.test',
        ]);
        $prematricula = Prematricula::create([
            'codigo' => Prematricula::generarCodigo(), 'user_id' => $docente->id, 'periodo_id' => $periodo->id,
            'estudiante_id' => $estudiante->id, 'tutor_id' => $tutor->id, 'nivel_id' => $nivel->id,
            'seccion_id' => $seccion->id, 'grupo_taller' => 'A', 'modalidad_id' => $modalidad->id,
            'colegio_procedencia' => 'CTP Los Chiles', 'anio_cursado_anterior' => (string) (now()->year - 1),
        ]);

        return compact('periodo', 'docente', 'encargadoBecas', 'estudiante', 'tutor', 'prematricula');
    }

    private function nombres(): array
    {
        return [
            'est_primer_apellido' => 'Pérez', 'est_segundo_apellido' => 'Rojas', 'est_nombre' => 'Juan',
            'enc_primer_apellido' => 'Rojas', 'enc_segundo_apellido' => 'Solís', 'enc_nombre' => 'María José',
        ];
    }

    private function datosTransporte(array $extra = []): array
    {
        return array_merge($this->nombres(), [
            'tut_genero' => 'Femenino', 'tut_nacionalidad' => 'Costarricense',
            'fecha_solicitud' => now()->toDateString(),
            'enc_telefono' => '88888888', 'enc_correo' => 'madre@example.test',
            'dir_provincia' => 'Alajuela', 'dir_canton' => 'Los Chiles', 'dir_distrito' => 'Caño Negro', 'dir_poblado' => 'Barrio Centro',
            'distancia_km' => '12.5', 'transporte_publico' => 'no', 'otro_centro_cercano' => 'no',
            'tiene_especialidad' => 'si', 'especialidad' => 'Contabilidad',
            'medios_transporte' => ['autobus_publico'], 'costo_diario' => '1200',
        ], $extra);
    }

    public function test_la_pagina_de_inicio_muestra_el_login_de_becas(): void
    {
        $this->get('/')->assertOk()->assertSee(route('becas.login'), false);
        $this->get('/becas/login')->assertOk()->assertSee('Formularios de Beca');
    }

    public function test_login_de_becas_rechaza_cuentas_sin_permiso(): void
    {
        $e = $this->prepararEscenario();

        $this->post('/becas/login', ['email' => $e['docente']->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('becas');

        $this->post('/becas/login', ['email' => $e['encargadoBecas']->email, 'password' => 'password'])
            ->assertRedirect(route('becas.index'));
        $this->assertAuthenticatedAs($e['encargadoBecas'], 'becas');
    }

    public function test_el_login_de_becas_solo_abre_becas(): void
    {
        $e = $this->prepararEscenario();
        $this->post('/becas/login', ['email' => $e['encargadoBecas']->email, 'password' => 'password']);

        $this->get('/becas')->assertOk()
            ->assertDontSee(route('prematricula.index'), false)
            ->assertSee(route('becas.logout'), false);
        $this->get('/prematricula')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_el_login_de_matricula_solo_abre_matricula(): void
    {
        $e = $this->prepararEscenario();
        $this->post('/login', ['email' => $e['encargadoBecas']->email, 'password' => 'password']);

        $this->get('/prematricula')->assertOk()->assertDontSee(route('becas.index'), false);
        $this->get('/becas')->assertRedirect(route('becas.login'));
        $this->get(route('becas.formulario', ['transporte', $e['estudiante']]))->assertRedirect(route('becas.login'));
    }

    public function test_matricula_y_becas_se_usan_a_la_vez_sin_sacarse(): void
    {
        $e = $this->prepararEscenario();
        $credenciales = ['email' => $e['encargadoBecas']->email, 'password' => 'password'];

        // Con matrícula abierta, el login de becas se muestra (antes mandaba al panel) y entrar no cierra matrícula.
        $this->post('/login', $credenciales);
        $this->get('/becas/login')->assertOk();
        $this->post('/becas/login', $credenciales)->assertRedirect(route('becas.index'));

        $this->assertAuthenticatedAs($e['encargadoBecas'], 'web');
        $this->assertAuthenticatedAs($e['encargadoBecas'], 'becas');
        $this->get('/prematricula')->assertOk();
        $this->get('/becas')->assertOk();

        // Salir de becas deja matrícula abierta.
        $this->post('/becas/logout')->assertRedirect('/');
        $this->assertGuest('becas');
        $this->get('/prematricula')->assertOk();

        // Y salir de matrícula deja becas abierto.
        $this->post('/becas/login', $credenciales);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest('web');
        $this->get('/becas')->assertOk();
    }

    public function test_docente_sin_permiso_no_entra_al_modulo_y_admin_si(): void
    {
        $e = $this->prepararEscenario();

        $this->actingAs($e['docente'], 'becas')->get('/becas')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create(), 'becas')->get('/becas')->assertOk();
    }

    public function test_buscar_por_cedula_lleva_al_formulario_o_avisa_si_no_existe(): void
    {
        $e = $this->prepararEscenario();

        $this->actingAs($e['encargadoBecas'], 'becas')
            ->get('/becas/buscar?tipo=transporte&cedula=111111111')
            ->assertRedirect(route('becas.formulario', ['transporte', $e['estudiante']]));

        $this->actingAs($e['encargadoBecas'], 'becas')
            ->from('/becas')
            ->get('/becas/buscar?tipo=transporte&cedula=999999999')
            ->assertSessionHasErrors('cedula');
    }

    public function test_formulario_precarga_la_matricula_y_solo_pide_lo_que_falta(): void
    {
        $e = $this->prepararEscenario();

        $response = $this->actingAs($e['encargadoBecas'], 'becas')
            ->get(route('becas.formulario', ['transporte', $e['estudiante']]));

        $response->assertOk();
        $response->assertSee('María José Rojas Solís');
        $response->assertSee('Caño Negro');
        // Apellidos separados y especialidad tomada del taller de 10°.
        $response->assertSee('name="est_primer_apellido" value="Pérez"', false);
        $response->assertSee('name="enc_nombre" value="María José"', false);
        $response->assertSee('value="Contabilidad"', false);
        // La nacionalidad del encargado no se pide en matrícula; el género
        // sale de la relación (Madre → Femenino), así que no se pregunta.
        $response->assertSee('name="tut_nacionalidad"', false);
        $response->assertDontSee('name="tut_genero"', false);
        // Los del estudiante sí están, no se vuelven a pedir.
        $response->assertDontSee('name="est_genero"', false);
    }

    public function test_guardar_crea_una_sola_solicitud_por_periodo_y_guarda_los_datos_del_encargado(): void
    {
        $e = $this->prepararEscenario();
        $url = route('becas.guardar', ['transporte', $e['estudiante']]);

        $this->actingAs($e['encargadoBecas'], 'becas')->post($url, $this->datosTransporte())
            ->assertRedirect(route('becas.index'));

        $this->assertSame('Femenino', $e['tutor']->fresh()->genero);
        $this->assertSame('Costarricense', $e['tutor']->fresh()->nacionalidad);

        // Segunda vez: actualiza la misma solicitud y ya no exige los datos del encargado.
        $this->actingAs($e['encargadoBecas'], 'becas')->post($url, $this->datosTransporte([
            'tut_genero' => null, 'tut_nacionalidad' => null, 'distancia_km' => '15',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, SolicitudBeca::count());
        $this->assertEquals(15, SolicitudBeca::first()->dato('distancia_km'));
    }

    public function test_te01_permite_marcar_varios_medios_con_un_costo_diario(): void
    {
        $e = $this->prepararEscenario();

        $this->actingAs($e['encargadoBecas'], 'becas')->post(
            route('becas.guardar', ['transporte', $e['estudiante']]),
            $this->datosTransporte([
                'medios_transporte' => ['autobus_publico', 'cabotaje_menor', 'vehiculo_4x4'],
                'costo_diario' => '4500',
            ])
        )->assertSessionHasNoErrors();

        $solicitud = SolicitudBeca::first();
        $this->assertSame(['autobus_publico', 'cabotaje_menor', 'vehiculo_4x4'], SolicitudBeca::mediosMarcados($solicitud->datos));
        // El costo se guarda aunque sea lancha o 4x4.
        $this->assertSame('4500', SolicitudBeca::costoDiario($solicitud->datos));

        $this->actingAs($e['encargadoBecas'], 'becas')
            ->get(route('becas.pdf', $solicitud))->assertOk();
    }

    public function test_lee_solicitudes_viejas_con_un_solo_medio(): void
    {
        $viejo = ['medio_transporte' => 'taxi', 'costo_diario' => '800'];
        $this->assertSame(['taxi'], SolicitudBeca::mediosMarcados($viejo));
        $this->assertSame('800', SolicitudBeca::costoDiario($viejo));
    }

    public function test_te01_pide_todo_lo_que_trae_el_formulario(): void
    {
        $e = $this->prepararEscenario();
        $url = route('becas.guardar', ['transporte', $e['estudiante']]);

        $this->actingAs($e['encargadoBecas'], 'becas')->post($url, $this->datosTransporte([
            'fecha_solicitud' => null, 'enc_telefono' => null, 'dir_poblado' => null, 'tiene_especialidad' => null,
        ]))->assertSessionHasErrors(['fecha_solicitud', 'enc_telefono', 'dir_poblado', 'tiene_especialidad']);

        // Si dice que SÍ está en especialidad, hay que decir en cuál.
        $this->actingAs($e['encargadoBecas'], 'becas')->post($url, $this->datosTransporte(['especialidad' => null]))
            ->assertSessionHasErrors('especialidad');

        // El "acuático" del formulario viejo ya no es una opción.
        $this->actingAs($e['encargadoBecas'], 'becas')->post($url, $this->datosTransporte(['medios_transporte' => ['acuatico']]))
            ->assertSessionHasErrors('medios_transporte.0');

        // Hay que marcar al menos un medio.
        $this->actingAs($e['encargadoBecas'], 'becas')->post($url, $this->datosTransporte(['medios_transporte' => []]))
            ->assertSessionHasErrors('medios_transporte');

        $this->assertSame(0, SolicitudBeca::count());
    }

    public function test_te01_no_guarda_lo_del_centro_educativo_y_guarda_el_no_de_especialidad(): void
    {
        $e = $this->prepararEscenario();

        $this->actingAs($e['encargadoBecas'], 'becas')->post(route('becas.guardar', ['transporte', $e['estudiante']]), $this->datosTransporte([
            'tiene_especialidad' => 'no', 'especialidad' => 'Contabilidad',
            'recibido_fecha' => '2026-02-03', 'recibido_nombre' => 'Ana Vargas',
            'revision_resultado' => 'cumple', 'revision_fecha' => '2026-02-10', 'observaciones' => 'Todo en orden',
        ]))->assertSessionHasNoErrors();

        $solicitud = SolicitudBeca::first();
        $this->assertNull($solicitud->dato('especialidad'));
        // "Para uso del centro educativo" se llena a mano en el impreso.
        $this->assertNull($solicitud->dato('revision_resultado'));
        $this->assertNull($solicitud->dato('revision_fecha'));
        // "Recibido" se llena solo: quien la registró y el día en que se hizo.
        $this->assertSame($e['encargadoBecas']->name, $solicitud->dato('recibido_nombre'));
        $this->assertSame(today()->toDateString(), $solicitud->dato('recibido_fecha'));
        $this->assertNull($solicitud->dato('observaciones'));
    }

    public function test_te01_precarga_telefono_correo_y_direccion(): void
    {
        $e = $this->prepararEscenario();

        $this->actingAs($e['encargadoBecas'], 'becas')
            ->get(route('becas.formulario', ['transporte', $e['estudiante']]))
            ->assertOk()
            ->assertSee('name="enc_telefono" value="88888888"', false)
            ->assertSee('name="enc_correo" value="madre@example.test"', false)
            ->assertSee('name="dir_distrito" value="Caño Negro"', false)
            ->assertSee('name="fecha_solicitud" value="' . today()->toDateString() . '"', false)
            ->assertDontSee('name="recibido_nombre"', false)
            ->assertDontSee('name="revision_resultado"', false);
    }

    public function test_al_ratificar_no_se_copia_la_revision_del_anio_anterior(): void
    {
        $e = $this->prepararEscenario();
        $e['periodo']->update(['activo' => false, 'fecha_inicio' => now()->subYear()->toDateString(), 'fecha_fin' => now()->subYear()->addDay()->toDateString()]);
        SolicitudBeca::create([
            'estudiante_id' => $e['estudiante']->id, 'periodo_id' => $e['periodo']->id, 'prematricula_id' => $e['prematricula']->id,
            'tipo' => 'transporte', 'datos' => $this->datosTransporte([
                'distancia_km' => '9', 'revision_resultado' => 'no_cumple', 'observaciones' => 'Del año pasado',
            ]),
        ]);

        $nuevo = Periodo::create([
            'anio' => now()->year + 1, 'nombre' => 'Matrícula ' . (now()->year + 1),
            'fecha_inicio' => now()->subDay()->toDateString(), 'fecha_fin' => now()->addDay()->toDateString(), 'activo' => true,
        ]);
        $e['prematricula']->replicate(['codigo'])->fill(['codigo' => 'PM-99999', 'periodo_id' => $nuevo->id])->save();

        $this->actingAs($e['encargadoBecas'], 'becas')
            ->get(route('becas.formulario', ['transporte', $e['estudiante']]))
            ->assertOk()
            ->assertSee('name="distancia_km" step="0.1" min="0" value="9"', false)
            ->assertDontSee('Del año pasado')
            ->assertDontSee('value="no_cumple" checked', false);
    }

    public function test_comedor_exige_la_fecha_de_nacimiento_del_encargado(): void
    {
        $e = $this->prepararEscenario();
        $url = route('becas.guardar', ['comedor', $e['estudiante']]);
        $datos = $this->nombres() + ['tut_nacionalidad' => 'Nicaragüense', 'integrantes' => 4, 'ingreso_mensual' => 250000, 'becas' => ['avancemos']];

        $this->actingAs($e['encargadoBecas'], 'becas')->post($url, $datos)
            ->assertSessionHasErrors('tut_fecha_nacimiento');

        $this->actingAs($e['encargadoBecas'], 'becas')->post($url, $datos + ['tut_fecha_nacimiento' => '1985-05-10'])
            ->assertSessionHasNoErrors();

        $this->assertSame('1985-05-10', $e['tutor']->fresh()->fecha_nacimiento->toDateString());
        $this->assertSame(['avancemos'], SolicitudBeca::first()->dato('becas'));
    }

    public function test_descarga_el_pdf_de_ambos_formularios(): void
    {
        $e = $this->prepararEscenario();
        $this->actingAs($e['encargadoBecas'], 'becas')->post(route('becas.guardar', ['transporte', $e['estudiante']]), $this->datosTransporte());
        $this->actingAs($e['encargadoBecas'], 'becas')->post(route('becas.guardar', ['comedor', $e['estudiante']]), $this->nombres() + [
            'tut_fecha_nacimiento' => '1985-05-10', 'integrantes' => 4, 'ingreso_mensual' => 250000,
        ]);

        foreach (SolicitudBeca::all() as $solicitud) {
            $response = $this->actingAs($e['encargadoBecas'], 'becas')->get(route('becas.pdf', $solicitud));
            $response->assertOk();
            $this->assertSame('application/pdf', $response->headers->get('content-type'));
        }
    }

    public function test_comedor_reutiliza_los_nombres_completados_en_transporte(): void
    {
        $e = $this->prepararEscenario();
        // En la matrícula el encargado quedó sin apellidos.
        $e['tutor']->update(['nombre_completo' => 'tomasa']);

        $this->actingAs($e['encargadoBecas'], 'becas')->post(
            route('becas.guardar', ['transporte', $e['estudiante']]),
            $this->datosTransporte(['enc_nombre' => 'Tomasa', 'enc_primer_apellido' => 'Solís', 'enc_segundo_apellido' => 'Acosta'])
        );

        $this->actingAs($e['encargadoBecas'], 'becas')
            ->get(route('becas.formulario', ['comedor', $e['estudiante']]))
            ->assertOk()
            ->assertSee('name="enc_primer_apellido" value="Solís"', false)
            ->assertSee('name="enc_segundo_apellido" value="Acosta"', false);
    }

    public function test_el_genero_del_encargado_sale_de_la_relacion(): void
    {
        $e = $this->prepararEscenario();
        // Aunque se haya guardado mal antes, "Madre" manda.
        $e['tutor']->update(['genero' => 'Masculino']);

        $this->actingAs($e['encargadoBecas'], 'becas')->post(
            route('becas.guardar', ['transporte', $e['estudiante']]),
            $this->datosTransporte(['tut_genero' => null])
        )->assertSessionHasNoErrors();

        $this->assertSame('Femenino', $e['tutor']->fresh()->genero);

        // Para "Tutor legal" sí se pregunta.
        $e['tutor']->update(['relacion' => 'Tutor legal', 'genero' => null]);
        $this->actingAs($e['encargadoBecas'], 'becas')
            ->get(route('becas.formulario', ['transporte', $e['estudiante']]))
            ->assertSee('name="tut_genero"', false);
    }

    public function test_admin_puede_dar_y_quitar_el_permiso_de_becas(): void
    {
        $e = $this->prepararEscenario();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.docentes.becas', $e['docente']));
        $this->assertTrue($e['docente']->fresh()->acceso_becas);

        $this->actingAs($admin)->post(route('admin.docentes.becas', $e['docente']));
        $this->assertFalse($e['docente']->fresh()->acceso_becas);

        $this->actingAs($e['docente'])->post(route('admin.docentes.becas', $e['docente']))->assertForbidden();
    }
}
