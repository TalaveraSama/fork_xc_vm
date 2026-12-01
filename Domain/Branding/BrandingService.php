<?php

namespace Yaxun\Domain\Branding;

/**
 * BrandingService — personalizacion del panel sin tocar la base de datos.
 *
 * Los valores viven en `config/branding.json` (un unico fichero, se copia y se
 * restaura junto al resto de `config/`), de modo que no hace falta ninguna
 * migracion. Los ficheros subidos (logo, video, favicon) van a
 * `Public/assets/admin/images/branding/` y `Public/assets/admin/videos/branding/`.
 *
 * Las rutas se guardan RELATIVAS (`assets/images/logo.png`) porque las paginas
 * del panel se sirven bajo `/{CODIGO}/`, y nginx mapea `/{CODIGO}/assets/` a
 * `Public/assets/admin/`.
 *
 * @package Yaxun_Domain_Branding
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */
class BrandingService {

	/** Tamano maximo aceptado por tipo de fichero (bytes). */
	private const MAX_IMAGE_SIZE = 4194304;   // 4 MB
	private const MAX_VIDEO_SIZE = 67108864;  // 64 MB

	/** @var array<string,mixed>|null Cache en memoria. */
	private static $rCache = null;

	/**
	 * Ruta del fichero de configuracion.
	 */
	public static function configPath(): string {
		return MAIN_HOME . 'config/branding.json';
	}

	/**
	 * Valores por defecto (= lo que trae el panel de serie).
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			'panel_name'       => 'Yaxun',
			'footer_text'      => '',
			'logo_login'       => 'assets/images/logo.png',
			'logo_topbar'      => 'assets/images/logo-topbar.png',
			'favicon'          => 'assets/images/favicon.ico',
			'login_video'      => 'assets/videos/login-bg.mp4',
			'login_video_webm' => '',
			'login_image'      => '',
			'login_title'      => 'Welcome Back',
			'login_subtitle'   => 'Sign in to your account',
			'support_enabled'  => 1,
			'support_scope'    => 'admin',
			'support_title'    => 'Support project',
			'support_intro'    => '',
			'support_rows'     => array(),
		);
	}

	/**
	 * Todos los valores (por defecto + guardados).
	 *
	 * @param bool $rReload Fuerza la relectura del fichero.
	 * @return array<string,mixed>
	 */
	public static function all(bool $rReload = false): array {
		if (self::$rCache !== null && !$rReload) {
			return self::$rCache;
		}

		$rSaved = array();
		$rFile = self::configPath();

		if (is_readable($rFile)) {
			$rDecoded = json_decode((string) file_get_contents($rFile), true);
			if (is_array($rDecoded)) {
				$rSaved = $rDecoded;
			}
		}

		self::$rCache = array_merge(self::defaults(), $rSaved);

		return self::$rCache;
	}

	/**
	 * Un valor concreto.
	 *
	 * @param string $rKey     Clave.
	 * @param mixed  $rDefault Valor de reserva.
	 * @return mixed
	 */
	public static function get(string $rKey, $rDefault = null) {
		$rAll = self::all();

		return array_key_exists($rKey, $rAll) ? $rAll[$rKey] : $rDefault;
	}

	/**
	 * Token CSRF determinista ligado a la sesion autenticada (funciona tras session_write_close()).
	 */
	public static function csrfToken(): string {
		$rPayload = 'branding:' . (string) ($_SESSION['hash'] ?? '') . ':' . (string) ($_SESSION['verify'] ?? '');
		$rSecret = defined('OPENSSL_EXTRA') ? (string) OPENSSL_EXTRA : 'xc_vm_branding';

		return hash_hmac('sha256', $rPayload, $rSecret);
	}

	public static function verifyCsrf(?string $rToken): bool {
		if (!is_string($rToken) || $rToken === '') {
			return false;
		}

		return hash_equals(self::csrfToken(), $rToken);
	}

	/**
	 * Filtra URLs de recursos (logos, fondos, favicon) para impedir esquemas ejecutables.
	 */
	public static function sanitizeAssetUrl(string $rUrl): string {
		$rUrl = trim($rUrl);

		if ($rUrl === '' || preg_match('/[\x00-\x20\x7f"\'<>`\\\\]/', $rUrl)) {
			return '';
		}

		if (preg_match('#^https?://#i', $rUrl) || strpos($rUrl, '//') === 0 || strpos($rUrl, '/') === 0) {
			return $rUrl;
		}

		// Ruta relativa: no puede llevar esquema (javascript:, data:, vbscript:...).
		$rFirstSlash = strpos($rUrl, '/');
		$rFirstColon = strpos($rUrl, ':');

		if ($rFirstColon !== false && ($rFirstSlash === false || $rFirstColon < $rFirstSlash)) {
			return '';
		}

		return $rUrl;
	}

	/**
	 * Filtra enlaces del bloque Support: solo http://, https://, mailto: y tel:.
	 */
	public static function sanitizeSupportLink(string $rUrl): string {
		$rUrl = trim($rUrl);

		if ($rUrl === '' || preg_match('/[\x00-\x20\x7f"\'<>`\\\\]/', $rUrl)) {
			return '';
		}

		return preg_match('#^(?:https?://|mailto:|tel:)#i', $rUrl) ? $rUrl : '';
	}

	/**
	 * URL del logo/video/favicon con reserva al valor por defecto y adaptacion por scope.
	 */
	public static function asset(string $rKey, ?string $rScope = null): string {
		$rValue = self::sanitizeAssetUrl((string) self::get($rKey, ''));
		$rDefaults = self::defaults();

		if ($rValue === '') {
			$rValue = (string) ($rDefaults[$rKey] ?? '');
		}

		$rResolvedScope = $rScope ?? strtolower((string) ($_SERVER['XC_SCOPE'] ?? 'admin'));

		if ($rResolvedScope === 'player' && strpos($rValue, 'assets/') === 0) {
			if ($rValue === 'assets/images/logo-topbar.png' || $rValue === 'assets/images/logo.png') {
				return 'images/logo.png';
			}

			if ($rValue === 'assets/images/favicon.ico') {
				return 'img/favicon.ico';
			}

			return substr($rValue, strlen('assets/'));
		}

		return $rValue;
	}

	public static function loginTitle(): string {
		$rValue = trim((string) self::get('login_title', ''));

		return $rValue !== '' ? $rValue : (string) self::defaults()['login_title'];
	}

	public static function loginSubtitle(): string {
		$rValue = trim((string) self::get('login_subtitle', ''));

		return $rValue !== '' ? $rValue : (string) self::defaults()['login_subtitle'];
	}

	public static function panelName(): string {
		$rValue = trim((string) self::get('panel_name', ''));

		return $rValue !== '' ? $rValue : 'Yaxun';
	}

	/**
	 * Filas del bloque Support ya normalizadas.
	 *
	 * @return array<int,array{label:string,value:string,link:string,icon:string}>
	 */
	public static function supportRows(): array {
		$rRows = self::get('support_rows', array());
		$rReturn = array();

		if (!is_array($rRows)) {
			return $rReturn;
		}

		foreach ($rRows as $rRow) {
			if (!is_array($rRow)) {
				continue;
			}

			$rLabel = trim((string) ($rRow['label'] ?? ''));
			$rValue = trim((string) ($rRow['value'] ?? ''));

			if ($rLabel === '' && $rValue === '') {
				continue;
			}

			$rReturn[] = array(
				'label' => $rLabel,
				'value' => $rValue,
				'link'  => self::sanitizeSupportLink((string) ($rRow['link'] ?? '')),
				'icon'  => trim((string) ($rRow['icon'] ?? '')),
			);
		}

		return $rReturn;
	}

	/**
	 * Hay bloque Support que mostrar?
	 */
	public static function hasSupport(): bool {
		if (empty(self::get('support_enabled', 1))) {
			return false;
		}

		return self::supportRows() !== [] || trim((string) self::get('support_intro', '')) !== '';
	}

	/**
	 * Visibilidad del bloque Support por area.
	 *
	 * admin    -> solo panel de administracion
	 * reseller -> admin + panel de reseller
	 * all      -> admin + reseller + portal de usuario
	 *
	 * @param string $rScope 'admin' | 'reseller' | 'user'
	 */
	public static function supportVisibleFor(string $rScope): bool {
		if (!self::hasSupport()) {
			return false;
		}

		$rAllowed = (string) self::get('support_scope', 'admin');

		switch ($rScope) {
			case 'admin':
				return true;

			case 'reseller':
				return in_array($rAllowed, array('reseller', 'all'), true);

			case 'user':
				return $rAllowed === 'all';
		}

		return false;
	}

	/**
	 * HTML del bloque Support (se incluye tal cual en admin, reseller o portal).
	 *
	 * @param object|null $rLanguage Traductor del panel (opcional).
	 */
	public static function renderSupportCard($rLanguage = null): string {
		if (!self::hasSupport()) {
			return '';
		}

		$rRows = self::supportRows();
		$rTitle = trim((string) self::get('support_title', ''));
		$rIntro = trim((string) self::get('support_intro', ''));
		$rCopyLabel = 'Copy';
		$rQrLabel = 'QR';

		if (is_object($rLanguage) && method_exists($rLanguage, 'get')) {
			$rTitle = $rTitle !== '' ? $rTitle : (string) $rLanguage::get('support_project');
		}

		$rTitle = $rTitle !== '' ? $rTitle : 'Support project';

		$rHtml = '<div class="card" id="branding-support"><div class="card-body">';
		$rHtml .= '<h4 class="header-title mb-3">' . htmlspecialchars($rTitle, ENT_QUOTES) . '</h4>';

		if ($rIntro !== '') {
			$rHtml .= '<p class="sub-header">' . nl2br(htmlspecialchars($rIntro, ENT_QUOTES)) . '</p>';
		}

		if ($rRows !== []) {
			$rHtml .= '<div class="table-responsive"><table class="table table-striped table-borderless mb-0"><tbody>';

			foreach ($rRows as $rRow) {
				$rHtml .= '<tr>';
				$rHtml .= '<td class="text-nowrap">';
				if ($rRow['icon'] !== '') {
					$rHtml .= '<i class="' . htmlspecialchars($rRow['icon'], ENT_QUOTES) . ' mr-2"></i>';
				}
				$rHtml .= htmlspecialchars($rRow['label'], ENT_QUOTES) . '</td>';
				$rHtml .= '<td class="text-monospace small">' . htmlspecialchars($rRow['value'], ENT_QUOTES) . '</td>';

				if ($rRow['link'] !== '') {
					$rHtml .= '<td class="text-center" style="width:60px;"><a class="btn btn-sm btn-outline-primary" href="'
						. htmlspecialchars($rRow['link'], ENT_QUOTES) . '" target="_blank" rel="noopener" title="Open"><i class="mdi mdi-open-in-new"></i></a></td>';
				} else {
					$rHtml .= '<td class="text-center" style="width:60px;"></td>';
				}

				if ($rRow['value'] !== '') {
					$rHtml .= '<td class="text-center text-nowrap" style="width:110px;">'
						. '<button type="button" class="btn btn-sm btn-outline-success branding-copy" data-value="'
						. htmlspecialchars($rRow['value'], ENT_QUOTES) . '" title="' . htmlspecialchars($rCopyLabel, ENT_QUOTES) . '"><i class="mdi mdi-content-copy"></i></button> '
						. '<button type="button" class="btn btn-sm btn-outline-primary branding-qr" data-value="'
						. htmlspecialchars($rRow['value'], ENT_QUOTES) . '" title="' . htmlspecialchars($rQrLabel, ENT_QUOTES) . '"><i class="mdi mdi-qrcode"></i></button>'
						. '</td>';
				} else {
					$rHtml .= '<td></td>';
				}

				$rHtml .= '</tr>';
			}

			$rHtml .= '</tbody></table></div>';
		}

		$rHtml .= '</div>';

		// JS propio: el bloque se usa tambien en areas que no cargan settings.php.
		$rHtml .= '<script>
(function () {
	if (window.xcBrandingSupport) { return; }
	window.xcBrandingSupport = true;

	function toast(msg) {
		if (window.jQuery && window.jQuery.toast) { window.jQuery.toast(msg); }
	}

	document.addEventListener("click", function (e) {
		var copyBtn = e.target.closest ? e.target.closest(".branding-copy") : null;
		if (copyBtn) {
			var value = copyBtn.getAttribute("data-value") || "";
			if (navigator.clipboard) {
				navigator.clipboard.writeText(value).then(function () { toast("Copied"); });
			} else {
				var tmp = document.createElement("textarea");
				tmp.value = value;
				document.body.appendChild(tmp);
				tmp.select();
				try { document.execCommand("copy"); toast("Copied"); } catch (err) {}
				document.body.removeChild(tmp);
			}
			return;
		}

		var qrBtn = e.target.closest ? e.target.closest(".branding-qr") : null;
		if (qrBtn) {
			var data = qrBtn.getAttribute("data-value") || "";
			var win = window.open("https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" + encodeURIComponent(data), "_blank", "noopener,noreferrer");
			if (win) { win.opener = null; }
		}
	});
})();
</script>';

		$rHtml .= '</div>';

		return $rHtml;
	}

	/**
	 * Guarda los valores enviados por el formulario.
	 *
	 * @param array<string,mixed> $rPost  $_POST
	 * @param array<string,mixed> $rFiles $_FILES
	 * @return array{ok:bool,errors:string[]}
	 */
	public static function saveFromPost(array $rPost, array $rFiles = array()): array {
		$rErrors = array();
		$rValues = self::all();

		$rTextFields = array(
			'panel_name',
			'footer_text',
			'logo_login',
			'logo_topbar',
			'favicon',
			'login_video',
			'login_video_webm',
			'login_image',
			'login_title',
			'login_subtitle',
			'support_title',
			'support_intro',
		);

		$rUrlFields = array('logo_login', 'logo_topbar', 'favicon', 'login_video', 'login_video_webm', 'login_image');

		foreach ($rTextFields as $rField) {
			if (array_key_exists($rField, $rPost)) {
				$rRaw = trim((string) $rPost[$rField]);
				if (in_array($rField, $rUrlFields, true) && $rRaw !== '') {
					$rClean = self::sanitizeAssetUrl($rRaw);
					if ($rClean === '') {
						$rErrors[] = $rField . ': URL o ruta no permitida.';
						continue;
					}
					$rValues[$rField] = $rClean;
				} else {
					$rValues[$rField] = $rRaw;
				}
			}
		}

		$rValues['support_enabled'] = empty($rPost['support_enabled']) ? 0 : 1;

		$rScope = (string) ($rPost['support_scope'] ?? 'admin');
		$rValues['support_scope'] = in_array($rScope, array('admin', 'reseller', 'all'), true) ? $rScope : 'admin';

		// Filas del bloque Support.
		$rValues['support_rows'] = array();

		if (!empty($rPost['support_label']) && is_array($rPost['support_label'])) {
			$rLabels = array_values($rPost['support_label']);
			$rValuesList = array_values((array) ($rPost['support_value'] ?? array()));
			$rLinks = array_values((array) ($rPost['support_link'] ?? array()));
			$rIcons = array_values((array) ($rPost['support_icon'] ?? array()));

			foreach ($rLabels as $rIndex => $rLabel) {
				$rLabel = trim((string) $rLabel);
				$rRowValue = trim((string) ($rValuesList[$rIndex] ?? ''));
				$rRawLink = trim((string) ($rLinks[$rIndex] ?? ''));
				$rLink = self::sanitizeSupportLink($rRawLink);
				$rIcon = trim((string) ($rIcons[$rIndex] ?? ''));

				if ($rRawLink !== '' && $rLink === '') {
					$rErrors[] = 'support_link[' . ($rIndex + 1) . ']: solo se admiten enlaces http:// o https://.';
					continue;
				}

				if ($rLabel === '' && $rRowValue === '') {
					continue;
				}

				$rValues['support_rows'][] = array(
					'label' => $rLabel,
					'value' => $rRowValue,
					'link'  => $rLink,
					'icon'  => $rIcon,
				);
			}
		}

		// Subidas de fichero (opcionales).
		foreach (array('logo_login' => 'image', 'logo_topbar' => 'image', 'favicon' => 'image', 'login_image' => 'image') as $rField => $rKind) {
			$rUploaded = self::storeUpload($rField, $rFiles[$rField] ?? array(), $rKind, $rErrors);

			if ($rUploaded !== null) {
				$rValues[$rField] = $rUploaded;
			}
		}

		$rVideo = self::storeUpload('login_video', $rFiles['login_video'] ?? array(), 'video', $rErrors);

		if ($rVideo !== null) {
			$rValues['login_video'] = $rVideo;
			$rValues['login_video_webm'] = '';
		}

		if ($rErrors !== []) {
			return array('ok' => false, 'errors' => $rErrors);
		}

		$rSaved = self::write($rValues);

		return array('ok' => $rSaved, 'errors' => $rSaved ? array() : array('No se pudo escribir config/branding.json (permisos).'));
	}

	/**
	 * Restaura una clave a su valor de fabrica y borra el fichero subido.
	 */
	public static function resetField(string $rField): bool {
		$rDefaults = self::defaults();

		if (!array_key_exists($rField, $rDefaults)) {
			return false;
		}

		$rValues = self::all();
		self::deleteStoredFile((string) ($rValues[$rField] ?? ''));
		$rValues[$rField] = $rDefaults[$rField];

		return self::write($rValues);
	}

	/**
	 * Valida y guarda un fichero subido.
	 *
	 * @return string|null URL relativa guardada, o null si no habia fichero.
	 */
	private static function storeUpload(string $rField, array $rFile, string $rKind, array &$rErrors): ?string {
		if ($rFile === array() || ($rFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
			return null;
		}

		if (($rFile['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
			$rErrors[] = $rField . ': upload failed (error ' . (int) $rFile['error'] . ').';

			return null;
		}

		$rMaxSize = $rKind === 'video' ? self::MAX_VIDEO_SIZE : self::MAX_IMAGE_SIZE;

		if ((int) ($rFile['size'] ?? 0) > $rMaxSize) {
			$rErrors[] = $rField . ': file too large (max ' . round($rMaxSize / 1048576) . ' MB).';

			return null;
		}

		// SVG se excluye deliberadamente: un .svg servido desde el mismo origen
		// puede ejecutar <script> en el contexto autenticado del panel.
		$rAllowed = $rKind === 'video'
			? array(
				'mp4'  => array('video/mp4'),
				'webm' => array('video/webm'),
			)
			: array(
				'png'  => array('image/png'),
				'jpg'  => array('image/jpeg'),
				'jpeg' => array('image/jpeg'),
				'gif'  => array('image/gif'),
				'webp' => array('image/webp'),
				'ico'  => array('image/x-icon', 'image/vnd.microsoft.icon'),
			);

		$rExtension = strtolower((string) pathinfo((string) ($rFile['name'] ?? ''), PATHINFO_EXTENSION));

		if (!array_key_exists($rExtension, $rAllowed)) {
			$rErrors[] = $rField . ': extension .' . $rExtension . ' not allowed.';

			return null;
		}

		$rTmpPath = (string) ($rFile['tmp_name'] ?? '');

		if (!is_uploaded_file($rTmpPath)) {
			$rErrors[] = $rField . ': invalid upload.';

			return null;
		}

		if (function_exists('finfo_open')) {
			$rFinfo = @finfo_open(FILEINFO_MIME_TYPE);
			if ($rFinfo !== false) {
				$rDetectedMime = strtolower((string) @finfo_file($rFinfo, $rTmpPath));
				@finfo_close($rFinfo);
				if ($rDetectedMime !== '' && !in_array($rDetectedMime, $rAllowed[$rExtension], true)) {
					$rErrors[] = $rField . ': MIME type ' . $rDetectedMime . ' does not match .' . $rExtension . '.';

					return null;
				}
			}
		}

		$rDirectory = $rKind === 'video'
			? MAIN_HOME . 'Public/assets/admin/videos/branding/'
			: MAIN_HOME . 'Public/assets/admin/images/branding/';

		if (!is_dir($rDirectory) && !@mkdir($rDirectory, 0755, true)) {
			$rErrors[] = $rField . ': could not create ' . $rDirectory;

			return null;
		}

		$rPrevious = (string) self::get($rField, '');
		$rNonce = substr(bin2hex(random_bytes(3)), 0, 6);
		$rFileName = $rField . '_' . date('YmdHis') . '_' . $rNonce . '.' . $rExtension;
		$rTarget = $rDirectory . $rFileName;

		if (!@move_uploaded_file($rTmpPath, $rTarget)) {
			$rErrors[] = $rField . ': could not move the uploaded file.';

			return null;
		}

		@chmod($rTarget, 0644);

		// Replicar imagenes en reseller/ y player/ para que el pie y cabeceras
		// de esos portales no devuelvan 404 bajo sus alias de nginx.
		if ($rKind === 'image') {
			foreach (array('reseller', 'player') as $rPeerScope) {
				$rPeerDir = MAIN_HOME . 'Public/assets/' . $rPeerScope . '/images/branding/';
				if (is_dir($rPeerDir) || @mkdir($rPeerDir, 0755, true)) {
					if (@copy($rTarget, $rPeerDir . $rFileName)) {
						@chmod($rPeerDir . $rFileName, 0644);
					}
				}
			}
		}

		$rStored = ($rKind === 'video' ? 'assets/videos/branding/' : 'assets/images/branding/') . $rFileName;

		if ($rPrevious !== '' && $rPrevious !== $rStored) {
			self::deleteStoredFile($rPrevious);
		}

		return $rStored;
	}

	/**
	 * Borra un fichero subido por el panel (solo dentro de las carpetas branding).
	 */
	private static function deleteStoredFile(string $rValue): void {
		foreach (array('assets/images/branding/', 'assets/videos/branding/') as $rPrefix) {
			if ($rValue === '' || strpos($rValue, $rPrefix) !== 0) {
				continue;
			}

			$rSubPath = substr($rValue, strlen('assets/'));
			$rScopes = $rPrefix === 'assets/images/branding/'
				? array('admin', 'reseller', 'player')
				: array('admin');

			foreach ($rScopes as $rScope) {
				$rBaseDir = MAIN_HOME . 'Public/assets/' . $rScope . '/' . ($rPrefix === 'assets/videos/branding/' ? 'videos/branding' : 'images/branding');
				$rBase = realpath($rBaseDir) ?: '';
				$rReal = realpath(MAIN_HOME . 'Public/assets/' . $rScope . '/' . $rSubPath);

				if ($rBase !== '' && $rReal !== false && strpos($rReal, $rBase . DIRECTORY_SEPARATOR) === 0) {
					@unlink($rReal);
				}
			}
		}
	}

	/**
	 * Escritura atomica del JSON.
	 */
	private static function write(array $rValues): bool {
		$rFile = self::configPath();
		$rJson = json_encode($rValues, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

		if ($rJson === false) {
			return false;
		}

		$rTmp = $rFile . '.tmp';

		if (@file_put_contents($rTmp, $rJson . "\n") === false) {
			return false;
		}

		if (!@rename($rTmp, $rFile)) {
			@unlink($rTmp);

			return false;
		}

		@chmod($rFile, 0640);
		self::$rCache = null;

		return true;
	}
}
