<?php
/**
 * Pruebas unitarias de AH_Calculos (sin WordPress).
 *
 * @package AH_Gestion_TI
 */

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de SEM, ITIL y métricas de disponibilidad.
 */
final class CalculosTest extends TestCase {

	public function test_campana_sem_academica_da_667_clics() {
		$e = AH_Calculos::estimar_sem(
			array(
				'presupuesto_mensual' => 3000,
				'cpc'                 => 4.5,
				'ctr'                 => 0.05,
				'conversion'          => 0.02,
				'ticket_promedio'     => 350,
				'cpm'                 => 35,
			)
		);
		$this->assertSame( 667, $e['clics'] );
		$this->assertSame( 100.0, $e['presupuesto_diario'] );
		$this->assertSame( 13340, $e['impresiones'] );
		$this->assertEqualsWithDelta( 13.3, $e['conversiones'], 0.01 );
		$this->assertSame( 85714, $e['impresiones_cpm'] );
	}

	public function test_sem_no_divide_entre_cero() {
		$e = AH_Calculos::estimar_sem( array( 'presupuesto_mensual' => 0, 'cpc' => 0, 'ctr' => 0, 'conversion' => 0 ) );
		$this->assertSame( 0, $e['clics'] );
		$this->assertSame( 0.0, $e['cpa'] );
		$this->assertSame( 0.0, $e['roas'] );
	}

	public function test_matriz_itil_de_prioridad() {
		$this->assertSame( 'critica', AH_Calculos::prioridad_itil( 'alto', 'alta' ) );
		$this->assertSame( 'media', AH_Calculos::prioridad_itil( 'medio', 'media' ) );
		$this->assertSame( 'baja', AH_Calculos::prioridad_itil( 'bajo', 'baja' ) );
		$this->assertSame( 'media', AH_Calculos::prioridad_itil( 'desconocido', 'x' ) );
	}

	public function test_sla_por_prioridad() {
		$this->assertSame( 4 * 3600, AH_Calculos::vencimiento_sla( 0, 'critica' ) );
		$this->assertSame( 72 * 3600, AH_Calculos::vencimiento_sla( 0, 'baja' ) );
		$this->assertSame( 48 * 3600, AH_Calculos::vencimiento_sla( 0, 'inexistente' ) );
	}

	public function test_numero_de_ticket() {
		$this->assertSame( 'AH-2026-000042', AH_Calculos::numero_ticket( 42, 2026 ) );
		$this->assertTrue( AH_Calculos::numero_valido( 'AH-2026-000042' ) );
		$this->assertFalse( AH_Calculos::numero_valido( "AH-2026-42' OR 1=1" ) );
	}

	public function test_disponibilidad_y_mttr() {
		$m = array(
			array( 't' => 0, 'codigo' => 200, 'ms' => 100 ),
			array( 't' => 3600, 'codigo' => 500, 'ms' => 50 ),
			array( 't' => 5400, 'codigo' => 0, 'ms' => 20000 ),
			array( 't' => 7200, 'codigo' => 200, 'ms' => 300 ),
		);
		$r = AH_Calculos::resumen_disponibilidad( $m );
		$this->assertSame( 50.0, $r['disponibilidad'] );
		$this->assertSame( 200.0, $r['promedio_ms'] );
		$this->assertSame( 60.0, $r['mttr_min'] );
		$this->assertSame( 1, $r['incidentes'] );
		$this->assertSame( array( '500' => 1, 'sin respuesta' => 1 ), $r['errores'] );
	}

	public function test_sin_muestras_no_inventa_metricas() {
		$r = AH_Calculos::resumen_disponibilidad( array() );
		$this->assertNull( $r['disponibilidad'] );
		$this->assertNull( $r['promedio_ms'] );
	}

	public function test_validaciones_de_configuracion() {
		$this->assertTrue( AH_Calculos::ga4_id_valido( 'G-ABC123XYZ' ) );
		$this->assertFalse( AH_Calculos::ga4_id_valido( 'UA-12345-1' ) );
		$this->assertSame( '527710000000', AH_Calculos::whatsapp_normalizado( '+52 771 000 0000' ) );
		$this->assertSame( '', AH_Calculos::whatsapp_normalizado( '123' ) );
	}

	public function test_dias_habiles_saltan_fin_de_semana() {
		// Viernes 6 de noviembre de 2026 + 1 día hábil = lunes 9.
		$viernes = new DateTimeImmutable( '2026-11-06 10:00' );
		$this->assertSame( '2026-11-09', AH_Calculos::sumar_dias_habiles( $viernes, 1 )->format( 'Y-m-d' ) );
		$this->assertSame( '2026-11-13', AH_Calculos::sumar_dias_habiles( $viernes, 5 )->format( 'Y-m-d' ) );
		$this->assertSame( '2026-11-06', AH_Calculos::sumar_dias_habiles( $viernes, 0 )->format( 'Y-m-d' ) );
	}

	public function test_ventana_de_entrega_por_tipo_de_envio() {
		$domingo = new DateTimeImmutable( '2026-11-08 21:52' );
		list( $min, $max ) = AH_Calculos::ventana_entrega( $domingo, 'estandar' );
		$this->assertSame( array( '2026-11-11', '2026-11-17' ), array( $min->format( 'Y-m-d' ), $max->format( 'Y-m-d' ) ) );
		list( $min, $max ) = AH_Calculos::ventana_entrega( $domingo, 'express' );
		$this->assertSame( array( '2026-11-09', '2026-11-11' ), array( $min->format( 'Y-m-d' ), $max->format( 'Y-m-d' ) ) );
	}

	public function test_correo_del_boletin() {
		$this->assertTrue( AH_Calculos::correo_boletin_valido( 'cliente@example.com' ) );
		$this->assertFalse( AH_Calculos::correo_boletin_valido( 'sin-arroba.com' ) );
		$this->assertFalse( AH_Calculos::correo_boletin_valido( '' ) );
		$this->assertFalse( AH_Calculos::correo_boletin_valido( str_repeat( 'a', 185 ) . '@x.com' ) );
	}

	public function test_csv_sin_formulas() {
		$this->assertSame( "'=HYPERLINK(\"x\")", AH_Calculos::csv_seguro( '=HYPERLINK("x")' ) );
		$this->assertSame( "'@SUM(A1)", AH_Calculos::csv_seguro( '@SUM(A1)' ) );
		$this->assertSame( 'cliente@example.com', AH_Calculos::csv_seguro( 'cliente@example.com' ) );
		$this->assertSame( '', AH_Calculos::csv_seguro( '' ) );
	}

	public function test_vigencia_del_enlace_de_verificacion() {
		$ahora = 1_800_000_000;
		$this->assertTrue( AH_Calculos::verificacion_vigente( $ahora + 3600, $ahora ) );
		$this->assertTrue( AH_Calculos::verificacion_vigente( $ahora, $ahora ) );
		$this->assertFalse( AH_Calculos::verificacion_vigente( $ahora - 1, $ahora ) );
		$this->assertFalse( AH_Calculos::verificacion_vigente( 0, $ahora ) );
	}

	public function test_dispositivo_desde_agente() {
		$this->assertSame( 'iPhone · Safari', AH_Calculos::dispositivo_desde_agente( 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1' ) );
		$this->assertSame( 'Android · Chrome', AH_Calculos::dispositivo_desde_agente( 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36' ) );
		$this->assertSame( 'Tableta Android · Samsung Internet', AH_Calculos::dispositivo_desde_agente( 'Mozilla/5.0 (Linux; Android 13; SM-X200) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/25.0 Chrome/121.0 Safari/537.36' ) );
		$this->assertSame( 'iPad · Chrome', AH_Calculos::dispositivo_desde_agente( 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/130.0 Mobile/15E148 Safari/604.1' ) );
		$this->assertSame( 'Windows · Edge', AH_Calculos::dispositivo_desde_agente( 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36 Edg/130.0' ) );
		$this->assertSame( 'Otro · Navegador', AH_Calculos::dispositivo_desde_agente( '' ) );
	}

	public function test_contrasena_legible() {
		$clave = AH_Calculos::contrasena_legible( 10 );
		$this->assertSame( 10, strlen( $clave ) );
		$this->assertMatchesRegularExpression( '/^[a-hjkmnp-zA-HJ-NP-Z2-9]+$/', $clave );
		$this->assertSame( 8, strlen( AH_Calculos::contrasena_legible( 3 ) ) );
	}

	public function test_videollamada_agenda_o_sala() {
		$this->assertFalse( AH_Calculos::videollamada_es_agenda( 'https://meet.google.com/ano-mhfk-sjo' ) );
		$this->assertFalse( AH_Calculos::videollamada_es_agenda( 'https://us05web.zoom.us/j/123' ) );
		$this->assertTrue( AH_Calculos::videollamada_es_agenda( 'https://calendly.com/artesanias/30min' ) );
		$this->assertTrue( AH_Calculos::videollamada_es_agenda( 'https://calendar.app.google/AbCd123' ) );
		$this->assertFalse( AH_Calculos::videollamada_es_agenda( '' ) );
	}
}
