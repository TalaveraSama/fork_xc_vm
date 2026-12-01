<?php
/**
 * Astra Cesbo-style UDP v2 CBR (WK2500) + Multi-Protocol Output Tab
 * Shared between Stream Edit (`stream.php`) and Created Channel Edit (`created_channel.php`).
 */

use Yaxun\Domain\Stream\UdpOutputService;

$rCurrentStreamObj = $rStream ?? ($rChannel ?? null);
$rUdpSavedMap = UdpOutputService::normalizeUdpPush($rCurrentStreamObj['udp_push'] ?? '');
$rUdpFlatRows = [];
foreach ($rUdpSavedMap as $rSrvId => $rEntries) {
	foreach ($rEntries as $rEntry) {
		$rEntry['server_id'] = intval($rSrvId);
		$rUdpFlatRows[] = $rEntry;
	}
}
$rLlhlsChecked = !empty($rCurrentStreamObj['llhls_enabled']);
$rUdpModesMap = $rUdpModes ?? UdpOutputService::MODES;
$rInterfacesByServer = $rServerInterfaces ?? UdpOutputService::buildServerInterfacesMap($rServers ?? []);
$rStreamingServerList = [];
foreach (($rServers ?? []) as $rSrv) {
	if (intval($rSrv['server_type'] ?? 0) === 0) {
		$rStreamingServerList[] = [
			'id'   => intval($rSrv['id']),
			'name' => $rSrv['server_name'] . (!empty($rSrv['server_ip']) ? ' (' . $rSrv['server_ip'] . ')' : ''),
		];
	}
}
?>
<div class="tab-pane" id="udp-output">
	<div class="row">
		<div class="col-12">
			<div class="alert bg-dark text-white border-0 mb-3" role="alert">
				<div class="d-flex flex-wrap align-items-center justify-content-between">
					<div>
						<strong><i class="mdi mdi-access-point-network mr-1 text-info"></i> Motor de Salida Multiformato &amp; UDP v2 CBR (Especial WK2500 / Cabecera DVB-QAM-ISDBT)</strong>
						<div class="small text-muted mt-1">
							Configure salidas UDP/RTP estilo <strong>Astra Cesbo</strong> seleccionando la tarjeta Ethernet exacta (<code>eth0</code>, <code>eth1</code>, <code>eno2</code>, <code>bond0</code>, VLAN o IP local). El modo <strong>UDP v2 CBR (WK2500)</strong> garantiza tasa de bits constante mediante relleno nulo MPEG-TS (<code>0x1FFF</code>), datagramas fijos de <code>1316 bytes (7×188)</code>, PCR cada <code>20 ms</code> (ETSI TR 101 290) y marcapasos de transmisión en kernel sin ráfagas VBR.
						</div>
					</div>
					<div class="mt-2 mt-md-0">
						<span class="badge badge-success px-2 py-1 mr-1">MPEG-TS</span>
						<span class="badge badge-success px-2 py-1 mr-1">HLS</span>
						<span class="badge badge-info px-2 py-1 mr-1">LL-HLS</span>
						<span class="badge badge-primary px-2 py-1 mr-1">RTMP</span>
						<span class="badge badge-warning px-2 py-1">UDP v2 CBR · WK2500</span>
					</div>
				</div>
			</div>

			<div class="form-group row mb-3 align-items-center bg-light p-2 rounded mx-0">
				<label class="col-md-5 col-form-label mb-0" for="llhls_enabled">
					<strong>Salida LL-HLS (Low-Latency HLS)</strong>
					<small class="d-block text-muted">Genera manifiesto paralelo de baja latencia (<code>.llhls</code> / <code>?llhls=1</code> con segmentos independientes de 1s y recarga bloqueante RFC 8216bis) además de HLS, MPEG-TS y RTMP.</small>
				</label>
				<div class="col-md-3">
					<input name="llhls_enabled" id="llhls_enabled" type="checkbox" <?= $rLlhlsChecked ? 'checked ' : '' ?>data-plugin="switchery" class="js-switch" data-color="#039cfd" />
				</div>
				<div class="col-md-4 text-md-right mt-2 mt-md-0">
					<small class="text-muted d-block">Nodos Edge y Proxy: <strong>Ilimitados (∞)</strong></small>
				</div>
			</div>

			<div class="card border mb-3">
				<div class="card-body py-2 px-3">
					<label class="mb-1 font-weight-bold"><i class="mdi mdi-flash-outline text-warning mr-1"></i> Entrada Rápida Estilo Astra Cesbo</label>
					<div class="form-row align-items-center">
						<div class="col-md-3 mb-2 mb-md-0">
							<select id="astra_quick_server" class="form-control" data-toggle="select2">
								<?php foreach ($rStreamingServerList as $rSrvOpt): ?>
									<option value="<?= $rSrvOpt['id'] ?>"><?= htmlspecialchars($rSrvOpt['name']) ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-7 mb-2 mb-md-0">
							<input type="text" id="astra_quick_url" class="form-control" placeholder="Ej: udp://eth1@239.1.1.1:1234#cbr=5000&amp;pnr=1&amp;tsid=1" />
						</div>
						<div class="col-md-2">
							<button type="button" class="btn btn-info btn-block waves-effect waves-light" onclick="window.YaxunUdpOutput.addFromAstraBar();">
								<i class="mdi mdi-plus-circle-outline mr-1"></i> Agregar URI
							</button>
						</div>
					</div>
					<small class="text-muted">Formato Astra soportado: <code>udp://&lt;interfaz_ethernet_o_ip&gt;@&lt;ip_destino&gt;:&lt;puerto&gt;#cbr=&lt;kbps&gt;&amp;pnr=&lt;service_id&gt;&amp;tsid=&lt;tsid&gt;&amp;ttl=&lt;ttl&gt;</code></small>
				</div>
			</div>

			<div id="udp_outputs_container"></div>

			<div id="udp_outputs_empty" class="text-center py-4 border rounded mb-3" style="display: none; background: rgba(0,0,0,0.02);">
				<i class="mdi mdi-lan-connect display-4 text-muted d-block mb-1"></i>
				<p class="mb-2 text-muted">No hay salidas UDP / WK2500 configuradas aún para este canal.</p>
				<button type="button" class="btn btn-primary btn-sm waves-effect waves-light" onclick="window.YaxunUdpOutput.addRow();">
					<i class="mdi mdi-plus mr-1"></i> Agregar Salida UDP por Tarjeta Ethernet
				</button>
			</div>

			<div class="d-flex justify-content-between align-items-center mb-3">
				<button type="button" class="btn btn-info waves-effect waves-light" onclick="window.YaxunUdpOutput.addRow();">
					<i class="mdi mdi-plus mr-1"></i> Nueva Salida UDP / WK2500 CBR
				</button>
				<small class="text-muted">Nota: El servidor seleccionado se activará automáticamente en el árbol de servidores al guardar.</small>
			</div>
		</div>
	</div>
	<ul class="list-inline wizard mb-0">
		<li class="prevb list-inline-item"><a href="javascript: void(0);" class="btn btn-secondary"><?= $language::get('prev') ?></a></li>
		<li class="nextb list-inline-item float-right"><a href="javascript: void(0);" class="btn btn-secondary"><?= $language::get('next') ?></a></li>
	</ul>
</div>

<script>
(function() {
	var serverList = <?= json_encode($rStreamingServerList) ?>;
	var serverInterfaces = <?= json_encode($rInterfacesByServer) ?>;
	var udpModes = <?= json_encode($rUdpModesMap) ?>;
	var initialRows = <?= json_encode($rUdpFlatRows) ?>;
	var rowCounter = 0;

	function escapeHtml(str) {
		return String(str === undefined || str === null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function parseAstraClient(raw) {
		raw = $.trim(raw || '');
		if (!raw) return null;
		var frag = '', query = '';
		var hIdx = raw.indexOf('#');
		if (hIdx !== -1) { frag = raw.substring(hIdx + 1); raw = raw.substring(0, hIdx); }
		var qIdx = raw.indexOf('?');
		if (qIdx !== -1) { query = raw.substring(qIdx + 1); raw = raw.substring(0, qIdx); }

		var proto = 'udp';
		var mProto = raw.match(/^(udp|rtp):\/\/(.*)$/i);
		var rest = mProto ? (proto = mProto[1].toLowerCase(), mProto[2]) : raw;

		var iface = 'auto';
		var atIdx = rest.indexOf('@');
		if (atIdx !== -1) {
			var cand = $.trim(rest.substring(0, atIdx));
			if (cand) iface = cand;
			rest = rest.substring(atIdx + 1);
		}
		rest = rest.replace(/^\/+|\/+$/g, '');
		var hp = rest.match(/^(\d{1,3}(?:\.\d{1,3}){3}):(\d{1,5})$/);
		if (!hp) return null;

		var params = {};
		var combined = (query ? query + '&' : '') + frag.replace(/;/g, '&');
		$.each(combined.split('&'), function(_, part) {
			part = $.trim(part);
			if (!part) return;
			var kv = part.split('=');
			params[$.trim(kv[0]).toLowerCase()] = kv.length > 1 ? $.trim(kv.slice(1).join('=')) : '1';
		});

		var cbr = 5000;
		if (params.cbr !== undefined && !isNaN(parseFloat(params.cbr))) {
			var v = parseFloat(params.cbr);
			cbr = (v > 0 && v < 200) ? Math.round(v * 1000) : Math.round(v);
		} else if (params.muxrate !== undefined && !isNaN(parseInt(params.muxrate, 10))) {
			var mv = parseInt(params.muxrate, 10);
			cbr = mv >= 300000 ? Math.round(mv / 1000) : mv;
		}

		return {
			enabled: 1,
			interface: params.localaddr || iface || 'auto',
			ip: hp[1],
			port: parseInt(hp[2], 10),
			mode: proto === 'rtp' ? 'rtp_cbr' : (params.vbr === '1' ? 'udp_std' : (params.mode || 'cbr_v2')),
			muxrate_kbps: cbr,
			pkt_size: parseInt(params.pkt_size || '1316', 10) || 1316,
			ttl: parseInt(params.ttl || '16', 10) || 16,
			pcr_period: parseInt(params.pcr_period || '20', 10) || 20,
			service_id: parseInt(params.pnr || params.service_id || '1', 10) || 1,
			tsid: parseInt(params.tsid || '1', 10) || 1,
			pmt_pid: parseInt(params.pmt_pid || '4096', 10) || 4096,
			start_pid: parseInt(params.start_pid || '256', 10) || 256,
			audio_kbps: parseInt(params.audio_kbps || '192', 10) || 192,
			service_name: params.name ? decodeURIComponent(params.name) : ''
		};
	}

	function formatAstraPreview(data) {
		var proto = data.mode === 'rtp_cbr' ? 'rtp' : 'udp';
		var iface = (data.interface && data.interface !== 'auto') ? (data.interface + '@') : '';
		var ip = data.ip || '239.1.1.1';
		var port = data.port || 1234;
		var uri = proto + '://' + iface + ip + ':' + port;
		var frag = [];
		if (data.mode !== 'udp_std') {
			frag.push('cbr=' + (data.muxrate_kbps || 5000));
			frag.push('sync');
		}
		if (data.service_id && parseInt(data.service_id, 10) !== 1) frag.push('pnr=' + parseInt(data.service_id, 10));
		if (data.tsid && parseInt(data.tsid, 10) !== 1) frag.push('tsid=' + parseInt(data.tsid, 10));
		if (data.ttl && parseInt(data.ttl, 10) !== 16) frag.push('ttl=' + parseInt(data.ttl, 10));
		if (frag.length > 0) uri += '#' + frag.join('&');
		return uri;
	}

	function populateNicOptions($select, serverId, selectedNic) {
		var list = serverInterfaces[serverId] || [{ id: 'auto', text: 'Auto (Tabla de rutas del sistema)' }];
		$select.empty();
		var found = false;
		$.each(list, function(_, item) {
			var isSel = String(item.id) === String(selectedNic || 'auto');
			if (isSel) found = true;
			$select.append(new Option(item.text, item.id, isSel, isSel));
		});
		if (selectedNic && !found) {
			$select.append(new Option(selectedNic + ' (Interfaz / IP definida)', selectedNic, true, true));
		}
		if ($select.hasClass('select2-hidden-accessible')) {
			$select.trigger('change.select2');
		}
	}

	function readRowData($card) {
		return {
			server_id: parseInt($card.find('.udp-server').val() || '0', 10),
			enabled: $card.find('.udp-enabled').is(':checked') ? 1 : 0,
			interface: $.trim($card.find('.udp-nic').val() || 'auto'),
			ip: $.trim($card.find('.udp-ip').val() || ''),
			port: parseInt($card.find('.udp-port').val() || '0', 10),
			mode: $card.find('.udp-mode').val() || 'cbr_v2',
			muxrate_kbps: parseInt($card.find('.udp-muxrate').val() || '5000', 10),
			pkt_size: parseInt($card.find('.udp-pktsize').val() || '1316', 10),
			ttl: parseInt($card.find('.udp-ttl').val() || '16', 10),
			pcr_period: parseInt($card.find('.udp-pcr').val() || '20', 10),
			service_id: parseInt($card.find('.udp-pnr').val() || '1', 10),
			tsid: parseInt($card.find('.udp-tsid').val() || '1', 10),
			pmt_pid: parseInt($card.find('.udp-pmtpid').val() || '4096', 10),
			start_pid: parseInt($card.find('.udp-startpid').val() || '256', 10),
			audio_kbps: parseInt($card.find('.udp-audiokbps').val() || '192', 10),
			service_name: $.trim($card.find('.udp-svcname').val() || '')
		};
	}

	function updateRowPreview($card) {
		var d = readRowData($card);
		$card.find('.udp-astra-preview').text(formatAstraPreview(d));
		var isCbr = d.mode !== 'udp_std';
		$card.find('.udp-muxrate-group').toggle(isCbr);
		$card.find('.udp-strict-audio-group').toggle(d.mode === 'cbr_v2_h264' || d.mode === 'cbr_v2_mpeg2');
		var mbps = ((d.muxrate_kbps || 5000) / 1000).toFixed(2);
		$card.find('.udp-cbr-badge').html(
			isCbr
				? ('<span class="badge badge-success">CBR Constante ' + (d.muxrate_kbps === 0 ? 'Auto (+25%)' : (mbps + ' Mbps')) + ' · ' + (d.pkt_size || 1316) + 'B · PCR ' + (d.pcr_period || 20) + 'ms</span>')
				: '<span class="badge badge-secondary">UDP Estándar (VBR)</span>'
		);
	}

	function toggleEmptyBanner() {
		var count = $('#udp_outputs_container .udp-output-card').length;
		$('#udp_outputs_empty').toggle(count === 0);
	}

	function addRow(initial) {
		rowCounter++;
		var d = $.extend({
			server_id: serverList.length > 0 ? serverList[0].id : 1,
			enabled: 1,
			interface: 'auto',
			ip: '',
			port: 1234,
			mode: 'cbr_v2',
			muxrate_kbps: 5000,
			pkt_size: 1316,
			ttl: 16,
			pcr_period: 20,
			service_id: 1,
			tsid: 1,
			pmt_pid: 4096,
			start_pid: 256,
			audio_kbps: 192,
			service_name: ''
		}, initial || {});

		var serverOptsHtml = '';
		$.each(serverList, function(_, s) {
			var sel = parseInt(s.id, 10) === parseInt(d.server_id, 10) ? ' selected' : '';
			serverOptsHtml += '<option value="' + s.id + '"' + sel + '>' + escapeHtml(s.name) + '</option>';
		});

		var modeOptsHtml = '';
		$.each(udpModes, function(mKey, mLabel) {
			var sel = String(mKey) === String(d.mode) ? ' selected' : '';
			modeOptsHtml += '<option value="' + escapeHtml(mKey) + '"' + sel + '>' + escapeHtml(mLabel) + '</option>';
		});

		var advId = 'udp_adv_' + rowCounter;
		var html = ''
			+ '<div class="card border mb-3 udp-output-card">'
			+ '  <div class="card-header bg-light py-2 px-3 d-flex flex-wrap justify-content-between align-items-center">'
			+ '    <div class="d-flex align-items-center">'
			+ '      <div class="custom-control custom-checkbox mr-3">'
			+ '        <input type="checkbox" class="custom-control-input udp-enabled" id="udp_en_' + rowCounter + '"' + (d.enabled ? ' checked' : '') + '>'
			+ '        <label class="custom-control-label font-weight-bold" for="udp_en_' + rowCounter + '">Salida Activa</label>'
			+ '      </div>'
			+ '      <code class="udp-astra-preview text-info small mr-2"></code>'
			+ '      <span class="udp-cbr-badge"></span>'
			+ '    </div>'
			+ '    <div class="mt-1 mt-sm-0">'
			+ '      <button type="button" class="btn btn-xs btn-outline-secondary mr-1" data-toggle="collapse" data-target="#' + advId + '">'
			+ '        <i class="mdi mdi-tune"></i> DVB / PIDs / WK2500'
			+ '      </button>'
			+ '      <button type="button" class="btn btn-xs btn-danger" onclick="window.YaxunUdpOutput.removeRow(this);">'
			+ '        <i class="mdi mdi-delete"></i>'
			+ '      </button>'
			+ '    </div>'
			+ '  </div>'
			+ '  <div class="card-body py-3 px-3">'
			+ '    <div class="form-row">'
			+ '      <div class="form-group col-md-3 mb-2">'
			+ '        <label class="small font-weight-bold mb-1">Servidor / Nodo Edge</label>'
			+ '        <select class="form-control udp-server">' + serverOptsHtml + '</select>'
			+ '      </div>'
			+ '      <div class="form-group col-md-4 mb-2">'
			+ '        <label class="small font-weight-bold mb-1 d-flex justify-content-between">'
			+ '          <span>Tarjeta Ethernet (NIC) / IP Salida</span>'
			+ '          <a href="javascript:void(0);" class="text-info udp-refresh-nics" title="Detectar tarjetas Ethernet en vivo del servidor"><i class="mdi mdi-refresh"></i> Detectar NICs</a>'
			+ '        </label>'
			+ '        <select class="form-control udp-nic"></select>'
			+ '      </div>'
			+ '      <div class="form-group col-md-3 mb-2">'
			+ '        <label class="small font-weight-bold mb-1">IP Destino (Multicast / Unicast)</label>'
			+ '        <input type="text" class="form-control udp-ip" placeholder="239.1.1.1 o IP WK2500" value="' + escapeHtml(d.ip) + '" />'
			+ '      </div>'
			+ '      <div class="form-group col-md-2 mb-2">'
			+ '        <label class="small font-weight-bold mb-1">Puerto UDP</label>'
			+ '        <input type="number" min="1" max="65535" class="form-control text-center udp-port" value="' + parseInt(d.port || 1234, 10) + '" />'
			+ '      </div>'
			+ '    </div>'
			+ '    <div class="form-row align-items-end">'
			+ '      <div class="form-group col-md-6 mb-1">'
			+ '        <label class="small font-weight-bold mb-1">Modo de Transporte UDP / Motor CBR</label>'
			+ '        <select class="form-control udp-mode">' + modeOptsHtml + '</select>'
			+ '      </div>'
			+ '      <div class="form-group col-md-4 mb-1 udp-muxrate-group">'
			+ '        <label class="small font-weight-bold mb-1">Bitrate Constante TS (kbps) <small class="text-muted">(Ej: 5000 = 5.0 Mbps)</small></label>'
			+ '        <div class="input-group">'
			+ '          <input type="number" min="0" max="150000" step="100" class="form-control udp-muxrate" value="' + parseInt(d.muxrate_kbps !== undefined ? d.muxrate_kbps : 5000, 10) + '" />'
			+ '          <div class="input-group-append">'
			+ '            <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-toggle="dropdown">Presets</button>'
			+ '            <div class="dropdown-menu dropdown-menu-right">'
			+ '              <a class="dropdown-item udp-preset" href="javascript:void(0);" data-kbps="3500">3.5 Mbps (SD WK2500)</a>'
			+ '              <a class="dropdown-item udp-preset" href="javascript:void(0);" data-kbps="5000">5.0 Mbps (HD WK2500 Estándar)</a>'
			+ '              <a class="dropdown-item udp-preset" href="javascript:void(0);" data-kbps="6500">6.5 Mbps (HD Alta Calidad)</a>'
			+ '              <a class="dropdown-item udp-preset" href="javascript:void(0);" data-kbps="8000">8.0 Mbps (Full HD Broadcast)</a>'
			+ '              <a class="dropdown-item udp-preset" href="javascript:void(0);" data-kbps="12000">12.0 Mbps (Contribución)</a>'
			+ '              <div class="dropdown-divider"></div>'
			+ '              <a class="dropdown-item udp-preset" href="javascript:void(0);" data-kbps="0">Auto (+25% sobre bitrate fuente)</a>'
			+ '            </div>'
			+ '          </div>'
			+ '        </div>'
			+ '      </div>'
			+ '      <div class="form-group col-md-2 mb-1 udp-strict-audio-group" style="display:none;">'
			+ '        <label class="small font-weight-bold mb-1">Audio CBR (kbps)</label>'
			+ '        <input type="number" min="64" max="640" step="32" class="form-control text-center udp-audiokbps" value="' + parseInt(d.audio_kbps || 192, 10) + '" />'
			+ '      </div>'
			+ '    </div>'
			+ '    <div class="collapse mt-2 pt-2 border-top" id="' + advId + '">'
			+ '      <div class="form-row">'
			+ '        <div class="form-group col-md-2 mb-1">'
			+ '          <label class="small text-muted mb-1">PNR / Service ID</label>'
			+ '          <input type="number" min="1" max="65535" class="form-control form-control-sm text-center udp-pnr" value="' + parseInt(d.service_id || 1, 10) + '" />'
			+ '        </div>'
			+ '        <div class="form-group col-md-2 mb-1">'
			+ '          <label class="small text-muted mb-1">TSID</label>'
			+ '          <input type="number" min="1" max="65535" class="form-control form-control-sm text-center udp-tsid" value="' + parseInt(d.tsid || 1, 10) + '" />'
			+ '        </div>'
			+ '        <div class="form-group col-md-2 mb-1">'
			+ '          <label class="small text-muted mb-1">PMT PID</label>'
			+ '          <input type="number" min="16" max="7936" class="form-control form-control-sm text-center udp-pmtpid" value="' + parseInt(d.pmt_pid || 4096, 10) + '" />'
			+ '        </div>'
			+ '        <div class="form-group col-md-2 mb-1">'
			+ '          <label class="small text-muted mb-1">Elementary Start PID</label>'
			+ '          <input type="number" min="32" max="3840" class="form-control form-control-sm text-center udp-startpid" value="' + parseInt(d.start_pid || 256, 10) + '" />'
			+ '        </div>'
			+ '        <div class="form-group col-md-1 mb-1">'
			+ '          <label class="small text-muted mb-1">PCR (ms)</label>'
			+ '          <input type="number" min="10" max="40" class="form-control form-control-sm text-center udp-pcr" value="' + parseInt(d.pcr_period || 20, 10) + '" />'
			+ '        </div>'
			+ '        <div class="form-group col-md-1 mb-1">'
			+ '          <label class="small text-muted mb-1">TTL</label>'
			+ '          <input type="number" min="1" max="255" class="form-control form-control-sm text-center udp-ttl" value="' + parseInt(d.ttl || 16, 10) + '" />'
			+ '        </div>'
			+ '        <div class="form-group col-md-2 mb-1">'
			+ '          <label class="small text-muted mb-1"> Paquete UDP (Bytes)</label>'
			+ '          <select class="form-control form-control-sm udp-pktsize">'
			+ '            <option value="1316"' + (parseInt(d.pkt_size || 1316, 10) === 1316 ? ' selected' : '') + '>1316 (7×188 WK2500)</option>'
			+ '            <option value="1128"' + (parseInt(d.pkt_size || 1316, 10) === 1128 ? ' selected' : '') + '>1128 (6×188)</option>'
			+ '            <option value="752"' + (parseInt(d.pkt_size || 1316, 10) === 752 ? ' selected' : '') + '>752 (4×188)</option>'
			+ '            <option value="188"' + (parseInt(d.pkt_size || 1316, 10) === 188 ? ' selected' : '') + '>188 (1×188)</option>'
			+ '          </select>'
			+ '        </div>'
			+ '      </div>'
			+ '      <div class="form-row mt-1">'
			+ '        <div class="form-group col-md-12 mb-0">'
			+ '          <label class="small text-muted mb-1">Nombre de Servicio SDT (Opcional — por defecto usa el nombre del canal)</label>'
			+ '          <input type="text" maxlength="64" class="form-control form-control-sm udp-svcname" placeholder="Nombre en tabla DVB SDT del WK2500" value="' + escapeHtml(d.service_name) + '" />'
			+ '        </div>'
			+ '      </div>'
			+ '    </div>'
			+ '  </div>'
			+ '</div>';

		var $card = $(html);
		$('#udp_outputs_container').append($card);

		var $srvSel = $card.find('.udp-server');
		var $nicSel = $card.find('.udp-nic');
		var $modeSel = $card.find('.udp-mode');

		populateNicOptions($nicSel, d.server_id, d.interface);

		if ($.fn.select2) {
			$srvSel.select2({ width: '100%' });
			$modeSel.select2({ width: '100%' });
			$nicSel.select2({
				width: '100%',
				tags: true,
				createTag: function(params) {
					var term = $.trim(params.term);
					if (!term) return null;
					return { id: term, text: term + ' (Interfaz / IP manual)' };
				}
			});
		}

		$srvSel.on('change', function() {
			var newSid = parseInt($(this).val() || '1', 10);
			populateNicOptions($nicSel, newSid, 'auto');
			updateRowPreview($card);
		});

		$card.on('input change', 'input, select', function() {
			// Auto-parse if user pastes full udp://eth1@239.1.1.1:1234 into IP box
			if ($(this).hasClass('udp-ip')) {
				var rawVal = $.trim($(this).val() || '');
				if (rawVal.indexOf('://') !== -1 || rawVal.indexOf('@') !== -1 || /:\d{1,5}/.test(rawVal)) {
					var parsed = parseAstraClient(rawVal);
					if (parsed) {
						$(this).val(parsed.ip);
						$card.find('.udp-port').val(parsed.port);
						if (parsed.interface && parsed.interface !== 'auto') {
							populateNicOptions($nicSel, parseInt($srvSel.val() || '1', 10), parsed.interface);
						}
						$modeSel.val(parsed.mode).trigger('change.select2');
						$card.find('.udp-muxrate').val(parsed.muxrate_kbps);
						$card.find('.udp-pnr').val(parsed.service_id);
						$card.find('.udp-tsid').val(parsed.tsid);
						$card.find('.udp-ttl').val(parsed.ttl);
					}
				}
			}
			updateRowPreview($card);
		});

		$card.find('.udp-preset').on('click', function() {
			$card.find('.udp-muxrate').val($(this).data('kbps')).trigger('change');
		});

		$card.find('.udp-refresh-nics').on('click', function() {
			var sid = parseInt($srvSel.val() || '1', 10);
			var curNic = $nicSel.val() || 'auto';
			var $btn = $(this);
			$btn.html('<i class="mdi mdi-loading mdi-spin"></i> Detectando...');
			$.getJSON('./api?action=get_server_nics&server_id=' + sid, function(resp) {
				if (resp && resp.result && $.isArray(resp.interfaces)) {
					serverInterfaces[sid] = resp.interfaces;
					populateNicOptions($nicSel, sid, curNic);
					if ($.toast) $.toast('Tarjetas Ethernet actualizadas para el servidor #' + sid);
				}
			}).always(function() {
				$btn.html('<i class="mdi mdi-refresh"></i> Detectar NICs');
			});
		});

		updateRowPreview($card);
		toggleEmptyBanner();
	}

	window.YaxunUdpOutput = {
		init: function() {
			$('#udp_outputs_container').empty();
			if (initialRows && initialRows.length > 0) {
				$.each(initialRows, function(_, row) {
					addRow(row);
				});
			}
			toggleEmptyBanner();
		},
		addRow: function(data) {
			addRow(data || {});
		},
		removeRow: function(btn) {
			$(btn).closest('.udp-output-card').remove();
			toggleEmptyBanner();
		},
		addFromAstraBar: function() {
			var raw = $.trim($('#astra_quick_url').val() || '');
			var parsed = parseAstraClient(raw);
			if (!parsed) {
				if ($.toast) {
					$.toast('Formato inválido. Use ej: udp://eth1@239.1.1.1:1234#cbr=5000');
				}
				return;
			}
			parsed.server_id = parseInt($('#astra_quick_server').val() || '1', 10);
			addRow(parsed);
			$('#astra_quick_url').val('');
		},
		serializeBeforeSubmit: function() {
			var grouped = {};
			var valid = true;
			var ipRegex = /^(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}$/;

			$('#udp_outputs_container .udp-output-card').each(function() {
				var d = readRowData($(this));
				if (!d.ip && (!d.port || d.port === 1234)) {
					return; // ignore blank row
				}
				if (!ipRegex.test(d.ip) || !d.port || d.port < 1 || d.port > 65535) {
					if ($.toast) {
						$.toast('Verifique la IP destino y puerto UDP (' + (d.ip || 'vacío') + ':' + d.port + ').');
					}
					$('a[href="#udp-output"]').trigger('click');
					valid = false;
					return false;
				}
				if (!grouped[d.server_id]) {
					grouped[d.server_id] = [];
				}
				var srvId = d.server_id;
				delete d.server_id;
				grouped[srvId].push(d);

				// Auto-activate the selected server in #server_tree if currently in offline
				if (d.enabled && $('#server_tree').length && $.jstree && $('#server_tree').jstree(true)) {
					var tree = $('#server_tree').jstree(true);
					var node = tree.get_node(String(srvId)) || tree.get_node(srvId);
					if (node && node.parent === 'offline') {
						tree.move_node(node, 'source', 'last');
					}
				}
			});

			$('#udp_push').val(JSON.stringify(grouped));
			return valid;
		}
	};

	$(document).ready(function() {
		window.YaxunUdpOutput.init();
	});
})();
</script>
