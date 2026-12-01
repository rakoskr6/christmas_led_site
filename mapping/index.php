<?php
	$title = 'Map the LEDs';
	include '../header.php';
	require __DIR__ . '/map_lib.php';
	$settings = map_settings();
?>
<style>
	.map-step { margin-top: 30px; }
	.map-photo { max-width: 100%; border: 1px solid #555; margin-top: 10px; }
	.map-status { padding: 12px 15px; border-radius: 4px; background: rgba(128, 128, 128, 0.15); }
	.map-status .progress { margin: 10px 0 0 0; }
	.map-summary dt { font-weight: bold; }
	.map-summary dd { margin-bottom: 6px; word-wrap: break-word; }
	#map-exposure { width: 120px; display: inline-block; }
</style>

	<div class="container">

		<div class="row">
			<h1 style="text-align: center">Map the LEDs</h1>
			<p>Image mode needs to know where each LED hangs on the tree. A webcam plugged into
			   the Pi finds them: it lights one LED at a time and looks for it in the photo.
			   Put the webcam where it sees the whole tree and won't be moved, and turn the room
			   lights off. Nobody needs to stand at the tree.</p>
			<p><strong>The lights turn off while a step runs</strong> (the mapper needs the Arduino)
			   and come back on when it's done or stopped.</p>
		</div>

		<!-- What's happening -->
		<div class="row map-step">
			<div class="map-status">
				<span id="map-state">Loading...</span>
				<button type="button" class="btn btn-danger btn-xs pull-right" id="map-cancel" style="display: none">Stop</button>
				<div class="progress" id="map-progress" style="display: none">
					<div class="progress-bar progress-bar-striped active" role="progressbar" style="width: 0%"></div>
				</div>
			</div>
		</div>

		<!-- 1. Framing -->
		<div class="row map-step">
			<h2>1. Check the framing</h2>
			<p>Lights every LED dimly and takes one photo. The whole tree should be in it.</p>
			<button type="button" class="btn btn-default map-job" data-job="photo">Take a framing photo</button>
			<div id="map-framing"></div>
		</div>

		<!-- 2. Scan -->
		<div class="row map-step">
			<h2>2. Scan the tree</h2>
			<p>Photographs each of the 500 LEDs on its own, then builds the map. Takes a few minutes.</p>

			<div class="slidecontainer">
				<p><strong>LED brightness while scanning:</strong> <span id="map-level-value"></span>
				   <br><small>Lower it if the LEDs show up as big blobs in the photos; raise it if many aren't found.</small></p>
				<input type="range" class="slider" id="map-level" min="1" max="<?php echo MAP_LEVEL_MAX; ?>"
				       value="<?php echo (int)$settings['level']; ?>">
			</div>

			<p><strong>Camera exposure:</strong>
			   <input type="text" class="form-control input-sm" id="map-exposure" placeholder="automatic"
			          value="<?php echo htmlspecialchars((string)($settings['exposure'] ?? '')); ?>">
			   <br><small>Empty is automatic. A number fixes it, in the camera's own units; only needed
			   if automatic doesn't work.</small></p>

			<p><strong>LEDs the camera can't see</strong> (behind the tree):<br>
				<label class="radio-inline"><input type="radio" name="map-hidden" value="guess"
					<?php if ($settings['hidden'] !== 'dark') echo 'checked'; ?>> Guess where they are from their neighbours</label>
				<label class="radio-inline"><input type="radio" name="map-hidden" value="dark"
					<?php if ($settings['hidden'] === 'dark') echo 'checked'; ?>> Leave them dark in image mode</label>
			</p>

			<button type="button" class="btn btn-primary map-job" data-job="scan"
			        data-confirm="Scan the tree? The lights will be off for a few minutes.">Scan the tree</button>
		</div>

		<!-- 3. Result -->
		<div class="row map-step">
			<h2>3. Check the map and use it</h2>
			<div id="map-result"><p>No scan yet.</p></div>
			<p>
				<button type="button" class="btn btn-default map-job" data-job="build"
				        title="Build the map again from the latest scan's photos, e.g. after changing what happens to LEDs the camera can't see">Rebuild the map</button>
				<button type="button" class="btn btn-success map-job" data-job="apply"
				        data-confirm="Use this map for image mode? The old one is kept as map.py.old.">Use this map</button>
			</p>
		</div>

		<div class="row"><br><br></div>
	</div>

	<script>
	var JOB_NAMES = {photo: 'Taking the framing photo', scan: 'Scanning the tree', build: 'Rebuilding the map',
	                 apply: 'Putting the new map in place'};
	var shown = {framing: null, preview: null};

	function esc(text) { return $('<div>').text(text == null ? '' : String(text)).html(); }

	function minutes(seconds) {
		if (seconds < 60) return Math.round(seconds) + ' s';
		return Math.round(seconds / 60) + ' min';
	}

	function showStatus(data) {
		var s = data.status, running = data.running, text, bar = $('#map-progress');
		if (running) {
			text = '<strong>' + esc(JOB_NAMES[running]) + '</strong>';
			if (s && s.state === 'running' && s.job === running) {
				text += ': ' + esc(s.step);
				if (s.total) {
					var pct = Math.round(100 * s.done / s.total);
					bar.show().find('.progress-bar').css('width', pct + '%');
					if (s.done > 5) {
						var elapsed = s.updated - s.started;   // includes connecting; close enough
						text += ' (about ' + minutes(elapsed / s.done * (s.total - s.done)) + ' left)';
					}
				} else {
					bar.hide();
				}
			} else {
				text += '...';
				bar.hide();
			}
		} else {
			bar.hide();
			if (!s) text = 'Nothing has run yet.';
			else if (s.state === 'done') text = '<span class="text-success">Done:</span> ' + esc(s.message);
			else if (s.state === 'cancelled') text = '<span class="text-warning">Stopped:</span> ' + esc(s.message);
			else if (s.state === 'failed') text = '<span class="text-danger">Failed:</span> ' + esc(s.message);
			else text = esc(s.message || s.state);
			if (s && s.finished) text += ' <small class="text-muted">(' + new Date(s.finished * 1000).toLocaleString() + ')</small>';
		}
		$('#map-state').html(text);
		$('#map-cancel').toggle(!!running);
		$('.map-job').prop('disabled', !!running);
		$('[data-job=build], [data-job=apply]').prop('disabled', !!running || !data.summary);
	}

	function showPhoto(name, where, caption, mtime) {
		if (mtime === shown[name]) return;
		shown[name] = mtime;
		if (!mtime) { $(where).html(''); return; }
		var url = 'image.php?name=' + name + '&v=' + mtime;
		$(where).html('<a href="' + url + '" target="_blank"><img class="map-photo" src="' + url + '" alt=""></a>' +
		              '<p><small class="text-muted">' + esc(caption) + ' Taken ' +
		              esc(new Date(mtime * 1000).toLocaleString()) + '. Click for full size.</small></p>');
	}

	function showSummary(data) {
		var m = data.summary;
		if (!m) { $('#map-result').html('<p>No scan yet.</p>'); shown.preview = null; return; }
		var html = '<dl class="map-summary">' +
			'<dt>Found</dt><dd>' + m.found + ' of ' + m.total + ' LEDs (scan ' + esc(m.scan) + ')</dd>';
		if (m.not_seen) html += '<dt>Not seen (' + (m.hidden === 'dark' ? 'left dark' : 'position guessed') +
		                        ')</dt><dd>' + esc(m.not_seen) + '</dd>';
		if (m.reflections) html += '<dt>Ignored as reflections</dt><dd>' + esc(m.reflections) + '</dd>';
		if (m.dim) html += '<dt>Dim (maybe seen through branches; check them)</dt><dd>' + esc(m.dim) + '</dd>';
		html += '</dl><div id="map-preview"></div>';
		if (!$('#map-preview').length || $('#map-result dl').data('built') !== m.built) {
			$('#map-result').html(html);
			$('#map-result dl').data('built', m.built);
			shown.preview = null;
		}
		showPhoto('preview', '#map-preview', 'Green numbers: LEDs found. Red: positions guessed.', data.images.preview);
	}

	function refresh() {
		$.getJSON('status.php').done(function(data) {
			showStatus(data);
			showPhoto('framing', '#map-framing', 'Framing photo.', data.images.framing);
			showSummary(data);
		}).fail(function() {
			$('#map-state').text("Can't reach the Pi.");
		}).always(function() {
			setTimeout(refresh, 2000);
		});
	}

	$('.map-job').on('click', function() {
		var job = this.dataset.job;
		if (this.dataset.confirm && !confirm(this.dataset.confirm)) return;
		$('.map-job').prop('disabled', true);
		$('#map-state').html('<strong>' + esc(JOB_NAMES[job]) + '</strong>...');
		$.post('run.php', {job: job}).fail(function(xhr) {
			alert(xhr.status === 409 ? 'Something else is running; wait for it to finish.' : "Couldn't start that.");
		});
	});

	$('#map-cancel').on('click', function() {
		if (!confirm('Stop it? The lights come back on.')) return;
		$.post('run.php', {job: 'cancel'}).fail(function() { alert("Couldn't stop it."); });
	});

	function saveSetting(data) {
		$.post('settings.php', data).fail(function() { alert("Couldn't save that setting."); });
	}
	var level = document.getElementById('map-level');
	$('#map-level-value').text(level.value);
	$(level).on('input', function() { $('#map-level-value').text(this.value); })
	        .on('change', function() { saveSetting({level: this.value}); });
	$('#map-exposure').on('change', function() { saveSetting({exposure: this.value}); });
	$('input[name=map-hidden]').on('change', function() { saveSetting({hidden: this.value}); });

	refresh();
	</script>

<?php include '../smallfooter.php';?>

</html>
