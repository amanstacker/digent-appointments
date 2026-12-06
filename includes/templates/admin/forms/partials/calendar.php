<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
$dgap_calendar_style  = $form['settings']['calendar_style'] ?? 'modern';
$dgap_design          = $form['settings']['design'] ?? 'flat';
$dgap_slot_position   = $form['settings']['slot_position'] ?? ( 'flat' === $dgap_design ? 'inside' : 'outside' );
$dgap_is_inline_slots = ( 'inline' === $dgap_calendar_style || ( 'flat' === $dgap_design && 'inside' === $dgap_slot_position ) );
?>
<div class="dgap-calendar disabled dgap-calendar-style-<?php echo esc_attr( $dgap_calendar_style ); ?>" data-slot-position="<?php echo esc_attr( $dgap_is_inline_slots ? 'inside' : 'outside' ); ?>">
	<div class="dgap-calendar-header">
		<button type="button" class="dgap-prev-month" type="button">&lsaquo;</button>
		<span class="dgap-month-label"></span>
		<button type="button" class="dgap-next-month" type="button">&rsaquo;</button>
	</div>

	<div class="dgap-calendar-weekdays">
		<span><?php echo esc_html__( 'Mon', 'digent-appointments' ); ?></span>
		<span><?php echo esc_html__( 'Tue', 'digent-appointments' ); ?></span>
		<span><?php echo esc_html__( 'Wed', 'digent-appointments' ); ?></span>
		<span><?php echo esc_html__( 'Thu', 'digent-appointments' ); ?></span>
		<span><?php echo esc_html__( 'Fri', 'digent-appointments' ); ?></span>
		<span><?php echo esc_html__( 'Sat', 'digent-appointments' ); ?></span>
		<span><?php echo esc_html__( 'Sun', 'digent-appointments' ); ?></span>
	</div>

	<div class="dgap-calendar-days">
		
	</div>
</div>
