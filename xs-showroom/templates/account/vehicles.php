<?php
// File: xs-showroom/templates/account/vehicles.php
/** "Xe của tôi": thêm/sửa/xóa, không giới hạn số lượng. Biến: object[] $vehicles, ?object $editing. */
defined( 'ABSPATH' ) || exit;
$is_edit = null !== $editing;
$v       = $editing;
?>
<div class="xs-myvehicles">
	<h2><?php esc_html_e( 'Xe của tôi', 'xs' ); ?></h2>

	<form class="xs-form xs-form--inline" method="post" action="<?php echo esc_url( wc_get_account_endpoint_url( 'xe-cua-toi' ) ); ?>" data-xs-form>
		<input type="hidden" name="xs_action" value="save_vehicle" />
		<input type="hidden" name="vehicle_id" value="<?php echo esc_attr( $is_edit ? (string) $v->id : '' ); ?>" />
		<?php wp_nonce_field( 'xs_save_vehicle_' . ( $is_edit ? (int) $v->id : 0 ), 'xs_nonce' ); ?>
		<h3><?php echo $is_edit ? esc_html__( 'Sửa xe', 'xs' ) : esc_html__( 'Thêm xe mới', 'xs' ); ?></h3>
		<div class="xs-grid-2">
			<div class="xs-field">
				<label for="xs-v-plate"><?php esc_html_e( 'Biển số', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
				<input type="text" id="xs-v-plate" name="xs_plate" value="<?php echo esc_attr( $is_edit ? $v->plate : '' ); ?>" maxlength="20" required />
			</div>
			<div class="xs-field">
				<label for="xs-v-year"><?php esc_html_e( 'Năm sản xuất', 'xs' ); ?></label>
				<input type="number" id="xs-v-year" name="xs_year" value="<?php echo esc_attr( $is_edit && $v->year ? (string) $v->year : '' ); ?>" min="1980" max="<?php echo esc_attr( (string) ( (int) gmdate( 'Y' ) + 1 ) ); ?>" />
			</div>
			<div class="xs-field">
				<label for="xs-v-brand"><?php esc_html_e( 'Hãng xe', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
				<input type="text" id="xs-v-brand" name="xs_brand" value="<?php echo esc_attr( $is_edit ? $v->brand : '' ); ?>" maxlength="100" required />
			</div>
			<div class="xs-field">
				<label for="xs-v-model"><?php esc_html_e( 'Dòng xe', 'xs' ); ?></label>
				<input type="text" id="xs-v-model" name="xs_model" value="<?php echo esc_attr( $is_edit ? $v->model : '' ); ?>" maxlength="100" />
			</div>
		</div>
		<div class="xs-field">
			<label for="xs-v-note"><?php esc_html_e( 'Ghi chú', 'xs' ); ?></label>
			<textarea id="xs-v-note" name="xs_note" rows="2" maxlength="500"><?php echo esc_textarea( $is_edit ? (string) $v->note : '' ); ?></textarea>
		</div>
		<div class="xs-form__actions">
			<button type="submit" class="xs-btn xs-btn--primary"><?php echo $is_edit ? esc_html__( 'Lưu thay đổi', 'xs' ) : esc_html__( 'Thêm xe', 'xs' ); ?></button>
			<?php if ( $is_edit ) : ?><a class="xs-btn xs-btn--ghost" href="<?php echo esc_url( wc_get_account_endpoint_url( 'xe-cua-toi' ) ); ?>"><?php esc_html_e( 'Hủy', 'xs' ); ?></a><?php endif; ?>
		</div>
	</form>

	<h3><?php esc_html_e( 'Danh sách xe', 'xs' ); ?></h3>
	<?php if ( ! $vehicles ) : ?>
		<p class="xs-hint"><?php esc_html_e( 'Bạn chưa thêm xe nào.', 'xs' ); ?></p>
	<?php else : ?>
		<ul class="xs-myvehicles__list">
			<?php foreach ( $vehicles as $item ) : ?>
				<li>
					<div>
						<strong><?php echo esc_html( XS_Customer_Vehicle_Service::label( $item ) ); ?></strong>
						<?php if ( $item->year ) : ?><span class="xs-hint"> · <?php echo esc_html( (string) $item->year ); ?></span><?php endif; ?>
						<?php if ( $item->note ) : ?><p class="xs-hint"><?php echo esc_html( $item->note ); ?></p><?php endif; ?>
					</div>
					<div class="xs-row-actions">
						<a class="xs-btn xs-btn--ghost" href="<?php echo esc_url( add_query_arg( 'sua', (int) $item->id, wc_get_account_endpoint_url( 'xe-cua-toi' ) ) ); ?>"><?php esc_html_e( 'Sửa', 'xs' ); ?></a>
						<form method="post" action="<?php echo esc_url( wc_get_account_endpoint_url( 'xe-cua-toi' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Xóa xe này khỏi danh sách?', 'xs' ) ); ?>');">
							<input type="hidden" name="xs_action" value="delete_vehicle" />
							<input type="hidden" name="vehicle_id" value="<?php echo esc_attr( (string) $item->id ); ?>" />
							<?php wp_nonce_field( 'xs_del_vehicle_' . (int) $item->id, 'xs_nonce' ); ?>
							<button type="submit" class="xs-btn xs-btn--ghost"><?php esc_html_e( 'Xóa', 'xs' ); ?></button>
						</form>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
