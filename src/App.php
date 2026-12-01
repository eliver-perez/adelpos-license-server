<?php
declare(strict_types=1);
namespace AdelPos\License;

use AdelPos\License\Application\{
	Access,
	ActivationService,
	Alerts,
	AdminService,
	AuthService,
	CatalogService,
	CloudService,
	CommercialService,
	DocumentService,
	LicenseActivator,
	LicenseHistory,
	LicenseMaterials,
	LicenseService,
	OfflineService,
	Operations,
	PaidPeriods,
	Payments,
	PlanService,
	RevisionPublisher,
	ScheduledChanges,
	TimeUnlocks,
	Transfers,
	TrustedDevices,
};
use AdelPos\License\Infrastructure\{
	Audit,
	Clock,
	Crypto,
	Database,
	PanelQueries,
	RateLimiter,
	ReadRepository,
	Sessions,
	SigningKeys,
	Totp,
};

final class App
{
	public readonly Clock $clock;
	public readonly Crypto $crypto;
	public readonly Audit $audit;
	public readonly Sessions $sessions;
	public readonly Totp $totp;
	public readonly AuthService $auth;
	public readonly TrustedDevices $trustedDevices;
	public readonly CatalogService $catalog;
	public readonly LicenseService $licenses;
	public readonly AdminService $admins;
	public readonly ReadRepository $read;
	public readonly PanelQueries $panel;
	public readonly SigningKeys $signingKeys;
	public readonly RevisionPublisher $publisher;
	public readonly ActivationService $activations;
	public readonly RateLimiter $rate;
	public readonly OfflineService $offline;
	public readonly Access $access;
	public readonly LicenseMaterials $materials;
	public readonly DocumentService $documents;
	public readonly Payments $payments;
	public readonly PlanService $plans;
	public readonly CommercialService $commercial;
	public readonly ScheduledChanges $scheduledChanges;
	public readonly Transfers $transfers;
	public readonly Alerts $alerts;
	public readonly CloudService $cloud;
	public readonly TimeUnlocks $unlocks;

	public function __construct(public readonly Config $config, public readonly Database $db, ?Clock $clock = null)
	{
		$this->clock = $clock ?? new Clock();
		$this->crypto = new Crypto($config);
		$this->audit = new Audit($db, $this->crypto, $this->clock);
		$this->sessions = new Sessions($db, $this->crypto, $this->clock);
		$this->totp = new Totp($this->clock);
		$rate = new RateLimiter($db, $this->crypto, $this->clock);
		$this->rate = $rate;
		$this->signingKeys = new SigningKeys($config, $db, $this->clock, $this->audit);
		$this->publisher = new RevisionPublisher($db, $this->clock, $this->signingKeys);
		$this->trustedDevices = new TrustedDevices($db, $this->clock, $this->audit, $this->sessions);
		$this->auth = new AuthService(
			$db,
			$this->crypto,
			$this->clock,
			$this->audit,
			$this->sessions,
			$rate,
			$this->totp,
			$this->trustedDevices,
		);
		$operations = new Operations($db, $this->crypto, $this->clock);
		$this->payments = new Payments($db, $this->clock, $this->audit);
		$history = new LicenseHistory($db, $this->audit, $this->clock);
		$this->cloud = new CloudService(
			$db,
			$operations,
			$this->clock,
			$this->publisher,
			$this->payments,
			$history,
			$this->audit,
		);
		$activator = new LicenseActivator($db, $this->clock, $this->publisher, $this->cloud);
		$this->alerts = new Alerts($db, $this->clock, $this->audit, $operations);
		$this->transfers = new Transfers(
			$db,
			$this->clock,
			$this->audit,
			$this->publisher,
			$activator,
			$operations,
			$this->auth,
			$this->alerts,
		);
		$this->activations = new ActivationService(
			$db,
			$this->clock,
			$this->crypto,
			$this->audit,
			$this->publisher,
			$activator,
			$rate,
			$this->transfers,
			$this->alerts,
		);
		$this->catalog = new CatalogService($db, $operations, $this->audit, $this->clock);
		$this->licenses = new LicenseService(
			$db,
			$operations,
			$this->audit,
			$this->clock,
			$this->crypto,
			$this->publisher,
			$this->payments,
			$history,
		);
		$this->plans = new PlanService(
			$db,
			$operations,
			$this->audit,
			$this->clock,
			$this->publisher,
			$history,
			$this->cloud,
			$this->alerts,
		);
		$this->scheduledChanges = new ScheduledChanges(
			$db,
			$this->clock,
			$this->publisher,
			$history,
			$this->audit,
			$this->cloud,
		);
		$this->commercial = new CommercialService(
			$db,
			$operations,
			$this->clock,
			$this->publisher,
			$this->payments,
			$history,
			$this->scheduledChanges,
			new PaidPeriods($db),
			$this->cloud,
		);
		$this->offline = new OfflineService(
			$db,
			$operations,
			$this->audit,
			$this->clock,
			$this->crypto,
			$this->publisher,
			$activator,
			$this->commercial,
			$this->transfers,
		);
		$this->admins = new AdminService(
			$db,
			$operations,
			$this->auth,
			$this->audit,
			$this->clock,
			$this->trustedDevices,
		);
		$this->unlocks = new TimeUnlocks($db, $this->clock, $this->audit, $this->signingKeys, $operations, $this->auth);
		$this->read = new ReadRepository($db, $this->clock);
		$this->panel = new PanelQueries($db, $this->clock);
		$this->access = new Access($db);
		$this->materials = new LicenseMaterials($db, $this->crypto, $this->audit, $this->access, $this->auth);
		$this->documents = new DocumentService(
			$db,
			$config,
			$this->clock,
			$this->crypto,
			$this->audit,
			$operations,
			$this->access,
			$this->materials,
			new \AdelPos\License\Infrastructure\CertificatePdf(),
		);
	}

	public static function boot(): self
	{
		$config = Config::load();
		$config->validate();
		$app = new self($config, Database::connect($config), null);
		// El servidor no arranca si su llave activa es de otro entorno de licencias.
		$app->signingKeys->assertEnvironment();
		return $app;
	}
}
