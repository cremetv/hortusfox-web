@if ($user->get('show_log'))
	@if (count($log) > 0)
		<div class="log">
			<div class="log-title">{{ __('app.log_title') }}</div>

			<div class="log-content">
				@foreach ($log as $entry)
					<div class="log-item">
						@if ($entry['link'])
						<a href="{{ $entry['link'] }}">
						@endif
						<span class="log-item-date">[{{ $entry['date'] }}]</span>
						<span class="log-item-user">({{ $entry['user'] }})</span>
						<span class="log-item-message">
							<span class="log-item-property">{{ $entry['property'] }}</span>
							=&gt;
							<span class="log-item-value">{{ $entry['value'] }}</span>
							@
							<span class="log-item-target">{{ $entry['target'] }}</span>
						</span>
						@if ($entry['link'])
						</a>
						@endif
					</div>
				@endforeach
			</div>
		</div>
	@endif
@endif
