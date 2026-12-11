<?php

declare(strict_types=1);

namespace ProtocoloElementor\Protocol;

use ProtocoloElementor\Plugin;

final class Mailer {

	/**
	 * @param array<string, mixed> $fields
	 */
	public function send_protocol( string $protocol, array $fields, string $form_name = '' ): bool {
		$email = $this->resolve_email( $fields );

		if ( '' === $email || ! is_email( $email ) ) {
			return false;
		}

		$subject = Plugin::adapt_message_for_form(
			__( 'Inscrição ProBEM', 'protocolo-elementor' ),
			$form_name
		);

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
		);

		$from_email = Plugin::from_email_for_form( $form_name );
		if ( '' !== $from_email && is_email( $from_email ) ) {
			$brand     = Plugin::brand_for_form( $form_name );
			$headers[] = sprintf( 'From: %s <%s>', $brand, $from_email );
			$headers[] = sprintf( 'Reply-To: %s', $from_email );
		}

		$body = $this->build_html_body( $protocol, $form_name );

		return (bool) wp_mail( $email, $subject, $body, $headers );
	}

	/**
	 * @param array<string, mixed> $fields
	 */
	private function resolve_email( array $fields ): string {
		$email = $this->field_value( $fields, 'email' );

		if ( '' !== $email && is_email( $email ) ) {
			return $email;
		}

		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}

			$type = strtolower( (string) ( $field['type'] ?? '' ) );

			if ( 'email' !== $type ) {
				continue;
			}

			$value = $this->extract_scalar( $field['value'] ?? '' );

			if ( '' !== $value && is_email( $value ) ) {
				return $value;
			}
		}

		foreach ( $fields as $field ) {
			$value = is_array( $field )
				? $this->extract_scalar( $field['value'] ?? '' )
				: $this->extract_scalar( $field );

			if ( '' !== $value && is_email( $value ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * @param array<string, mixed> $fields
	 */
	private function field_value( array $fields, string $id ): string {
		if ( ! array_key_exists( $id, $fields ) ) {
			return '';
		}

		$value = $fields[ $id ];

		if ( is_array( $value ) && array_key_exists( 'value', $value ) ) {
			$value = $value['value'];
		}

		return $this->extract_scalar( $value );
	}

	/**
	 * @param mixed $value
	 */
	private function extract_scalar( $value ): string {
		if ( is_array( $value ) ) {
			$value = implode( ', ', array_map( 'strval', $value ) );
		}

		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return trim( (string) $value );
	}

	private function build_html_body( string $protocol, string $form_name ): string {
		if ( Plugin::is_consorcio_form( $form_name ) ) {
			return $this->build_consorcio_html_body( $protocol );
		}

		$brand = Plugin::adapt_message_for_form( 'ProBEM', $form_name );
		$intro = Plugin::adapt_message_for_form(
			__( 'Parabéns! Você se inscreveu para participar do ProBEM!', 'protocolo-elementor' ),
			$form_name
		);
		$follow_up = __(
			'Seu cadastro já está em nosso banco de reservas. Entraremos em contato conforme disponibilidade de vagas. Agora, é só aguardar. Boa sorte!',
			'protocolo-elementor'
		);
		$label = __( 'Seu protocolo', 'protocolo-elementor' );
		$outro = __( 'Acompanhe as próximas fases em', 'protocolo-elementor' );
		$site_url = Plugin::site_url_for_form( $form_name );
		$site_label = 'adesaf.org.br';
		$sign = Plugin::adapt_message_for_form(
			__( 'Atenciosamente,<br>Equipe ProBEM', 'protocolo-elementor' ),
			$form_name
		);

		$protocol_escaped   = esc_html( $protocol );
		$brand_escaped      = esc_html( $brand );
		$intro_escaped      = esc_html( $intro );
		$follow_up_escaped  = esc_html( $follow_up );
		$label_escaped      = esc_html( $label );
		$outro_escaped      = esc_html( $outro );
		$site_url_escaped   = esc_url( $site_url );
		$site_label_escaped = esc_html( $site_label );
		// $sign contém <br> intencional.
		$sign_safe = wp_kses(
			$sign,
			array(
				'br' => array(),
			)
		);

		return <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$brand_escaped}</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Georgia,'Times New Roman',serif;">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:32px 16px;">
		<tr>
			<td align="center">
				<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border:1px solid #e5e7eb;">
					<tr>
						<td style="padding:28px 32px 12px;border-bottom:1px solid #e5e7eb;">
							<p style="margin:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:13px;letter-spacing:0.08em;text-transform:uppercase;color:#6b7280;">
								{$brand_escaped}
							</p>
						</td>
					</tr>
					<tr>
						<td style="padding:36px 32px 40px;">
							<p style="margin:0 0 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:16px;line-height:1.5;color:#111827;">
								{$intro_escaped}
							</p>
							<p style="margin:0 0 28px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:16px;line-height:1.5;color:#111827;">
								{$follow_up_escaped}
							</p>
							<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border:1px solid #e5e7eb;">
								<tr>
									<td align="center" style="padding:28px 20px;">
										<p style="margin:0 0 8px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:12px;letter-spacing:0.1em;text-transform:uppercase;color:#6b7280;">
											{$label_escaped}
										</p>
										<p style="margin:0;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:26px;line-height:1.3;letter-spacing:0.06em;color:#111827;font-weight:600;">
											{$protocol_escaped}
										</p>
									</td>
								</tr>
							</table>
							<p style="margin:28px 0 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:14px;line-height:1.6;color:#6b7280;">
								{$outro_escaped} <a href="{$site_url_escaped}" style="color:#111827;text-decoration:underline;">{$site_label_escaped}</a>
							</p>
							<p style="margin:32px 0 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:14px;line-height:1.6;color:#374151;">
								{$sign_safe}
							</p>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
HTML;
	}

	private function build_consorcio_html_body( string $protocol ): string {
		$brand_escaped    = esc_html( 'Consórcio' );
		$protocol_escaped = esc_html( $protocol );
		$label_escaped    = esc_html__( 'Seu protocolo', 'protocolo-elementor' );
		$title_escaped    = esc_html__( 'Manifestação de interesse registrada com sucesso!', 'protocolo-elementor' );
		$p1_escaped       = esc_html__(
			'Agradecemos o interesse da sua entidade em integrar o 1º Consórcio Brasileiro Associativo de Cannabis para Uso Medicinal, iniciativa pioneira no País, que nasce do compromisso coletivo com a ampliação e a democratização do acesso à Cannabis medicinal.',
			'protocolo-elementor'
		);
		$p2_escaped       = esc_html__(
			'O Consórcio encontra-se em fase de implantação. Assim que essa etapa for concluída, entraremos em contato para informar os próximos passos e as orientações para adesão.',
			'protocolo-elementor'
		);
		$p3_escaped       = esc_html__(
			'Importante: guarde o número do seu protocolo. Recomendamos que faça uma captura de tela (print) ou tire uma foto para futuras consultas.',
			'protocolo-elementor'
		);
		$p4_escaped       = esc_html__(
			'Agradecemos a confiança e o interesse em construir conosco esse novo capítulo da história da Cannabis medicinal no Brasil.',
			'protocolo-elementor'
		);

		return <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$brand_escaped}</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Georgia,'Times New Roman',serif;">
	<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:32px 16px;">
		<tr>
			<td align="center">
				<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border:1px solid #e5e7eb;">
					<tr>
						<td style="padding:28px 32px 12px;border-bottom:1px solid #e5e7eb;">
							<p style="margin:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:13px;letter-spacing:0.08em;text-transform:uppercase;color:#6b7280;">
								{$brand_escaped}
							</p>
						</td>
					</tr>
					<tr>
						<td style="padding:36px 32px 40px;">
							<p style="margin:0 0 18px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:17px;font-weight:600;line-height:1.45;color:#111827;">
								{$title_escaped}
							</p>
							<p style="margin:0 0 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:15px;line-height:1.6;color:#111827;">
								{$p1_escaped}
							</p>
							<p style="margin:0 0 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:15px;line-height:1.6;color:#111827;">
								{$p2_escaped}
							</p>
							<p style="margin:0 0 24px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:15px;line-height:1.6;color:#111827;">
								{$p3_escaped}
							</p>
							<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border:1px solid #e5e7eb;">
								<tr>
									<td align="center" style="padding:28px 20px;">
										<p style="margin:0 0 8px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:12px;letter-spacing:0.1em;text-transform:uppercase;color:#6b7280;">
											{$label_escaped}
										</p>
										<p style="margin:0;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:26px;line-height:1.3;letter-spacing:0.06em;color:#111827;font-weight:600;">
											{$protocol_escaped}
										</p>
									</td>
								</tr>
							</table>
							<p style="margin:24px 0 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;font-size:15px;line-height:1.6;color:#374151;">
								{$p4_escaped}
							</p>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
HTML;
	}
}
