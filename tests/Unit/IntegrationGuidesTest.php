<?php
declare(strict_types=1);
namespace AdelPos\License\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Las guías de integración (docs/INTEGRACION_ADEL_POS.md y docs/INTEGRACION_CLOUD.md; etapa 6, Fase 7, y etapa 7,
 * Fase 2) remiten al contrato V1.1 vigente, con su revisión editorial: citan su SHA-256, cada sección que nombran
 * existe, y los archivos, las funciones del verificador de referencia y los casos de prueba que nombran existen, con
 * las cifras que dicen.
 */
final class IntegrationGuidesTest extends TestCase
{
	private const GUIDES = ['docs/INTEGRACION_ADEL_POS.md', 'docs/INTEGRACION_CLOUD.md'];

	private static function root(): string
	{
		return dirname(__DIR__, 2);
	}

	private static function read(string $path): string
	{
		return (string) file_get_contents(self::root() . '/' . $path);
	}

	/** @return array<string, mixed> */
	private static function vectors(): array
	{
		return json_decode(self::read('contracts/v1/fixtures/vectors.json'), true, 512, JSON_THROW_ON_ERROR);
	}

	public function testBothGuidesReferToTheContractInForce(): void
	{
		$hash = hash_file('sha256', self::root() . '/docs/CONTRATO_LICENCIAS_ADEL_POS.md');
		foreach (self::GUIDES as $guide) {
			$text = self::read($guide);
			self::assertStringContainsString('**versión 1.1** (SHA-256 `' . $hash . '`)', $text, $guide);
			self::assertStringContainsString('Si esta guía y el contrato difieren, manda el contrato.', $text, $guide);
			self::assertStringContainsString('verificador de referencia de la etiqueta `v1.1.1`', $text, $guide);
			// La V1.1 con su revisión editorial (etapa 7): la condición bien formada y la «source» desconocida.
			self::assertStringContainsString('**revisión editorial** (Anexo C)', $text, $guide);
		}
	}

	public function testEverySectionTheGuidesCiteExistsInTheContract(): void
	{
		$contract = self::read('docs/CONTRATO_LICENCIAS_ADEL_POS.md');
		foreach (self::GUIDES as $guide) {
			preg_match_all('/§(\d+(?:\.\d+)?)/u', self::read($guide), $cited);
			self::assertNotEmpty($cited[1], $guide);
			foreach (array_unique($cited[1]) as $section) {
				$heading = str_contains($section, '.') ? '### ' . $section . ' ' : '## ' . $section . '. ';
				self::assertStringContainsString("\n" . $heading, $contract, $guide . ': §' . $section);
			}
		}
	}

	public function testEveryFileAndVerifierFunctionTheGuidesNameExists(): void
	{
		$verifier = '';
		foreach (glob(self::root() . '/contracts/v1/verify/*.go') ?: [] as $file) {
			$verifier .= (string) file_get_contents($file);
		}
		foreach (self::GUIDES as $guide) {
			$text = self::read($guide);
			// Rutas del repositorio entre comillas invertidas; un «*» es un patrón que debe encontrar algo.
			preg_match_all('~`((?:contracts|tests|bin|docs)/[A-Za-z0-9_./*-]+)`~', $text, $paths);
			self::assertNotEmpty($paths[1], $guide);
			foreach (array_unique($paths[1]) as $path) {
				self::assertNotEmpty(glob(self::root() . '/' . rtrim($path, '/')) ?: [], $guide . ': ' . $path);
			}
			// Los nombres de Go de los ejemplos y los que la guía cita, como `EvaluateFeature` o
			// `Verifier.VerifyUnlock(…)`: funciones, tipos y campos del verificador. time.Now() es de Go, y los
			// comentarios no cuentan.
			preg_match_all('/^```go\n(.*?)^```$/ms', $text, $examples);
			$code = (string) preg_replace('~//[^\n]*~', '', implode("\n", $examples[1]));
			$code = str_replace('time.Now().UTC()', '', $code);
			preg_match_all('/(?<![.\w])[A-Z][a-z]\w*/', $code, $names);
			preg_match_all('/`(?:Verifier\.)?([A-Z][a-z]\w*)(?:\([^`]*\))?`/', $text, $cited);
			self::assertNotEmpty($cited[1], $guide);
			foreach (array_unique([...$names[0], ...$cited[1]]) as $name) {
				self::assertMatchesRegularExpression('/\b' . $name . '\b/', $verifier, $guide . ': ' . $name);
			}
			preg_match_all('/(?<![.\w])([A-Z][a-z]\w*)\(/', $code . ' ' . implode(' ', $cited[0]), $calls);
			foreach (array_unique($calls[1]) as $function) {
				self::assertMatchesRegularExpression(
					'/^func (?:\(v Verifier\) )?' . $function . '\(/m',
					$verifier,
					$guide . ': ' . $function,
				);
			}
		}
		self::assertStringContainsString(
			'bin/signing-key.php --action=export',
			self::read('docs/INTEGRACION_CLOUD.md'),
		);
	}

	public function testTheCasesTheGuidesNameExistWithTheirCounts(): void
	{
		$vectors = self::vectors();
		foreach (self::GUIDES as $guide) {
			$text = self::read($guide);
			foreach (
				[
					'feature_cases',
					'feature_licenses',
					'feature_edge_licenses',
					'feature_negative_licenses',
					'unlock_cases',
					'request_conflicts',
					'negative_licenses',
					'revision_cases',
					'temporal_states',
					'signing_keys',
				]
				as $section
			) {
				if (str_contains($text, '`' . $section . '`')) {
					self::assertArrayHasKey($section, $vectors, $guide . ': ' . $section);
				}
			}
		}
		$guide = self::read('docs/INTEGRACION_ADEL_POS.md');
		self::assertStringContainsString(
			'Los ' . count($vectors['feature_cases']) . ' casos de `feature_cases`',
			$guide,
		);
		self::assertStringContainsString('Los ' . count($vectors['unlock_cases']) . ' casos de `unlock_cases`', $guide);
		// Las condiciones que la guía cita por nombre son las de los casos.
		$cases = array_column($vectors['feature_cases'], 'feature');
		foreach (['source_otro_texto', 'source_numero'] as $feature) {
			self::assertContains($feature, $cases, $feature);
			self::assertStringContainsString('`' . $feature . '`', $guide, $feature);
		}
		// La guía de la nube explica cada motivo de EvaluateFeature: los de una función inactiva, en la tabla de
		// las cuatro condiciones de su sección 4, y los de una activa, después.
		$cloud = self::read('docs/INTEGRACION_CLOUD.md');
		$start = (int) strpos($cloud, "\n## 4. ");
		$evaluation = substr($cloud, $start, (int) strpos($cloud, "\n## 5. ") - $start);
		preg_match_all('/^\|.*\|$/m', $evaluation, $rows);
		foreach (array_unique(array_column($vectors['feature_cases'], 'expected_reason')) as $reason) {
			$where = in_array($reason, ['active', 'grace'], true) ? $evaluation : implode("\n", $rows[0]);
			self::assertStringContainsString('`' . $reason . '`', $where, $reason);
		}
	}

	public function testTheCloudGuideStatesTheRulesOfSection101(): void
	{
		$cloud = self::read('docs/INTEGRACION_CLOUD.md');
		foreach (
			[
				'| De pruebas | Solo las llaves `test` |',
				'| De producción | Solo las llaves `production` |',
				'**más alta por `license_id`**',
				'**No usa `issued_at` para ordenar.**',
				'la instalación vinculada',
				'**decide con la regla de «función activa» de la §4.1 y la hora de su propio servidor**',
				'**Para seguir enviando datos, hay que volver a vincular**',
				'lo más que se pierde es un mes',
				'**Una consulta directa de la nube al servidor de licencias** queda fuera de esta versión',
			]
			as $rule
		) {
			self::assertStringContainsString($rule, $cloud, $rule);
		}
	}

	public function testTheAdelPosGuideCoversWhatChangedInVersion11(): void
	{
		$guide = self::read('docs/INTEGRACION_ADEL_POS.md');
		foreach (
			[
				// Compatibilidad: una versión 1.0 sigue funcionando, con su prueba automatizada.
				'tests/Unit/LegacyVerifierCompatibilityTest.php',
				'**En AD-EL POS, `ahora` es el `ahora_efectivo` de la §5.6**',
				'**tampoco cobrar, cancelar ni aplicar descuentos**',
				'**Es solo orientativo, porque no va firmado.**',
				'**primero se corrige la hora del equipo y después se importa el archivo**',
				'**aunque sea menor**',
				'guarda el `unlock_id` como usado',
				'la operación lleva un **`request_id` nuevo**',
				'**cada una ocupa su propio cupo**',
				'`23456789ABCDEFGHJKMNPQRSTUVWXYZ`',
				'**consulta la actualización poco antes de que venza el `until` de `cloud`**',
			]
			as $text
		) {
			self::assertStringContainsString($text, $guide, $text);
		}
		// El alfabeto de la guía es el del servidor.
		self::assertSame('23456789ABCDEFGHJKMNPQRSTUVWXYZ', \AdelPos\License\Domain\ActivationCode::ALPHABET);
	}
}
