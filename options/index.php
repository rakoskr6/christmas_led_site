<?php
	$title = 'LED Christmas Lights';
	include '../header.php';
?>
<body>

	<div class="container">

        <!-- Picture or patterns -->
<?php
    require_once __DIR__ . '/music_settings.php';
    require_once __DIR__ . '/images.php';
    $config = music_setting_values();
    $showing_picture = !empty($config['load_image']);
    $current_image = current_image($config);
?>
		<div class="row">
			<h1 style="text-align: center">Picture or Patterns</h1>
			<p style="text-align: center">Show a picture on the tree, or the colour patterns. Picking a picture shows it straight away.</p>
		</div>

		<div class="row" style="text-align: center">
			<div class="btn-group" role="group" id="show-choice">
				<button type="button" class="btn <?php echo $showing_picture ? 'btn-default' : 'btn-primary'; ?>" data-show="patterns">Patterns</button>
				<button type="button" class="btn <?php echo $showing_picture ? 'btn-primary' : 'btn-default'; ?>" data-show="picture">Picture</button>
			</div>
			<br><br>
		</div>

		<style>
		.image-choice { display: block; width: 100%; padding: 4px; margin-bottom: 12px; color: inherit;
		                background: none; border: 3px solid transparent; border-radius: 6px; }
		.image-choice img { display: block; width: 100%; aspect-ratio: 1; object-fit: contain; background: #000; }
		.image-choice span { display: block; font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
		.image-choice.chosen { border-color: #df691a; }   /* the theme's btn-primary orange */
		</style>
		<div class="row">
<?php foreach (led_images() as $name): ?>
			<div class="col-xs-4 col-sm-3 col-md-2">
				<button type="button" class="image-choice<?php echo $name === $current_image ? ' chosen' : ''; ?>"
				        data-image="<?php echo htmlspecialchars($name); ?>" title="<?php echo htmlspecialchars($name); ?>">
					<img src="thumb.php?name=<?php echo rawurlencode($name); ?>" alt="" loading="lazy">
					<span><?php echo htmlspecialchars(pathinfo($name, PATHINFO_FILENAME)); ?></span>
				</button>
			</div>
<?php endforeach; ?>
		</div>

		<script>
		function showChoice(show) {
		  $('#show-choice button').removeClass('btn-primary').addClass('btn-default')
		    .filter('[data-show="' + show + '"]').removeClass('btn-default').addClass('btn-primary');
		}
		$('#show-choice button').on('click', function() {
		  var show = this.dataset.show;
		  $.post('image.php', {show: show})
		    .done(function() { showChoice(show); })
		    .fail(function() { alert("Couldn't switch that."); });
		});
		$('.image-choice').on('click', function() {
		  var button = this;
		  $.post('image.php', {image: button.dataset.image})
		    .done(function() {
		      $('.image-choice').removeClass('chosen');
		      $(button).addClass('chosen');
		      showChoice('picture');
		    })
		    .fail(function() { alert("Couldn't show that picture."); });
		});
		</script>

        <!-- Volume -->

		<div class="row">
			<h1 style="text-align: center">Volume</h1>
		</div>

		<div class="row">
			<div class="slidecontainer">
				<?php
                    // Current capture volume (0-100), or 50 if it can't be read
                    $volume = filter_var(trim((string)shell_exec(LED_DIR . '/website_get_volume.sh')), FILTER_VALIDATE_INT,
                                         ['options' => ['min_range' => 0, 'max_range' => 100]]);
                    if ($volume === false) {
                        $volume = 50;
                    }
                ?>
				<input type="range" min="0" max="100" value="<?php echo $volume; ?>" class="slider" id="volRange">
				<p>Volume: <span id="volume"></span>%</p>
				</div>

				<script>
				var slider_vol = document.getElementById("volRange");
				var output_vol = document.getElementById("volume");
				output_vol.innerHTML = slider_vol.value;

				// Show the number while dragging; set the volume when the slider is let go
				slider_vol.oninput = function() {
				  output_vol.innerHTML = this.value;
				}
				slider_vol.onchange = function() {
				  $.post("volume.php", {volume: this.value})
				    .fail(function() { alert("Couldn't set the volume."); });
				}
				</script>	
			</div>

        <!-- Brightness and music mode -->
<?php
    require_once __DIR__ . '/music_settings.php';
    $values = music_setting_values();
?>
		<div class="row">
			<h1 style="text-align: center">Brightness and Music Mode</h1>
			<p style="text-align: center">Changes apply straight away.</p>
		</div>

<?php foreach (MUSIC_SETTINGS as $name => $s):
        $value = is_numeric($values[$name] ?? null) ? (float)$values[$name] : $s['min'];
        $value = max($s['min'], min($s['max'], $value)); ?>
		<div class="row">
			<div class="slidecontainer">
				<p><strong><?php echo htmlspecialchars($s['label']); ?>:</strong>
				   <span class="setting-value"></span>
				   <br><small><?php echo htmlspecialchars($s['hint']); ?></small></p>
				<input type="range" class="slider music-setting"
				       data-setting="<?php echo htmlspecialchars($name); ?>"
				       data-unit="<?php echo htmlspecialchars($s['unit']); ?>"
				       min="<?php echo $s['min']; ?>" max="<?php echo $s['max']; ?>"
				       step="<?php echo $s['step']; ?>" value="<?php echo $value; ?>">
			</div>
		</div>
<?php endforeach; ?>

		<div class="row" style="text-align: center">
			<button type="button" class="btn btn-default" id="music-defaults">Back to defaults</button>
			<br><br>
		</div>

		<script>
		function showSetting(slider) {
		  var v = parseFloat(slider.value), unit = slider.dataset.unit, text;
		  if (unit === 'percent') text = Math.round(v * 100) + '%';
		  else if (unit === 's') text = v.toFixed(2) + ' s';
		  else if (unit === 'x') text = v.toFixed(1) + '\u00d7';
		  else text = v.toFixed(1);
		  $(slider).closest('.slidecontainer').find('.setting-value').text(text);
		}
		$('.music-setting').each(function() { showSetting(this); })
		  // Show the number while dragging; save it when the slider is let go
		  .on('input', function() { showSetting(this); })
		  .on('change', function() {
		    var data = {};
		    data['settings[' + this.dataset.setting + ']'] = this.value;
		    $.post('setting.php', data).fail(function() { alert("Couldn't save that setting."); });
		  });
		$('#music-defaults').on('click', function() {
		  $.post('setting.php', {defaults: 1})
		    .done(function() { location.reload(); })
		    .fail(function() { alert("Couldn't reset the settings."); });
		});
		</script>

		<div class="row">
			<h1 style="text-align: center">Select a Pattern (static mode only)</h1>
		</div>
		<div class="row">
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Pattern 1</button>
			</div>
			
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Pattern 2</button>
			</div>
			
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Pattern 3</button>
			</div>
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Pattern 4</button>
			</div>
		</div>

		<div class="row">
			<br>
		</div>

		<div class="row">
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Pattern 5</button>
			</div>
			
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Pattern 6</button>
			</div>
			
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Pattern 7</button>
			</div>
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Pattern 8</button>
			</div>
		</div>


		<div class="row">
			<br>
			<br>
		</div>


		<div class="row">
			<h1 style="text-align: center">Select Colors (static mode only)</h1>
		</div>

		<div class="row">
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Red</button>
			</div>
			
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Green</button>
			</div>
			
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">White</button>
			</div>
			<div class ="col-xs-3">
				<button type="button" class="btn btn-default">Blue</button>
			</div>
		</div>

	</div>


<?php include '../smallfooter.php';?>


</html>
