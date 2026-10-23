-- Stability missing images - database erp_050
-- Dibuat: 2026-10-23 10:02:37
-- Jumlah file: 32
-- Ekstrak isi ZIP ke: storage/app/public/ (sehingga menjadi storage/app/public/stability/...)
-- Jalankan SQL setelah file fisik diekstrak.

SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  9, '0 minggu', '2025-07-28', 0, 0,
  'stability/9/week-0/1n-KLRpUdj_17536751930453236492924321287059_-_Admin_RND_LCA.jpg', '17536751930453236492924321287059 - Admin RND LCA.jpg', 'image/jpeg', 2347195, '{\"source\":\"google_drive\",\"drive_id\":\"1n-KLRpUdjrgflpcdBpFbTNaY4vAfLsAG\",\"source_url\":\"https://drive.google.com/open?id=1n-KLRpUdjrgflpcdBpFbTNaY4vAfLsAG\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 9
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/9/week-0/1n-KLRpUdj_17536751930453236492924321287059_-_Admin_RND_LCA.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  10, '0 minggu', '2026-01-28', 0, 0,
  'stability/10/week-0/1CUTv_5UeN_176958594305630245015819616227_-_Stabtes_Lunaray.jpg', '176958594305630245015819616227 - Stabtes Lunaray.jpg', 'image/jpeg', 2916511, '{\"source\":\"google_drive\",\"drive_id\":\"1CUTv_5UeNR8P6GcEpcydyN1NuPDt4iFu\",\"source_url\":\"https://drive.google.com/open?id=1CUTv_5UeNR8P6GcEpcydyN1NuPDt4iFu\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 10
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/10/week-0/1CUTv_5UeN_176958594305630245015819616227_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  11, '0 minggu', '2026-02-27', 0, 0,
  'stability/11/week-0/1AhXmQEkPx_1772162359199267073741337065067_-_Stabtes_Lunaray.jpg', '1772162359199267073741337065067 - Stabtes Lunaray.jpg', 'image/jpeg', 3423144, '{\"source\":\"google_drive\",\"drive_id\":\"1AhXmQEkPxFGtTtU7hbNCjP11ulC8ehuG\",\"source_url\":\"https://drive.google.com/open?id=1AhXmQEkPxFGtTtU7hbNCjP11ulC8ehuG\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 11
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/11/week-0/1AhXmQEkPx_1772162359199267073741337065067_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  12, '0 minggu', '2026-02-27', 0, 0,
  'stability/12/week-0/1P3cbQCmm3_17721635556738427665008133232734_-_Stabtes_Lunaray.jpg', '17721635556738427665008133232734 - Stabtes Lunaray.jpg', 'image/jpeg', 2972085, '{\"source\":\"google_drive\",\"drive_id\":\"1P3cbQCmm3gRpiBXXlGl5GGp2C5VyYZuC\",\"source_url\":\"https://drive.google.com/open?id=1P3cbQCmm3gRpiBXXlGl5GGp2C5VyYZuC\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 12
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/12/week-0/1P3cbQCmm3_17721635556738427665008133232734_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  16, '0 minggu', '2026-04-13', 0, 0,
  'stability/16/week-0/1-X_xG5QR0_17760471062895196661739949197231_-_Stabtes_Lunaray.jpg', '17760471062895196661739949197231 - Stabtes Lunaray.jpg', 'image/jpeg', 3415552, '{\"source\":\"google_drive\",\"drive_id\":\"1-X_xG5QR0vijQ82ni3Vn2bz4ZeBgpDB7\",\"source_url\":\"https://drive.google.com/open?id=1-X_xG5QR0vijQ82ni3Vn2bz4ZeBgpDB7\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 16
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/16/week-0/1-X_xG5QR0_17760471062895196661739949197231_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  17, '0 minggu', '2026-04-13', 0, 0,
  'stability/17/week-0/1VsUIpsuDZ_17760473970601515760915056775347_-_Stabtes_Lunaray.jpg', '17760473970601515760915056775347 - Stabtes Lunaray.jpg', 'image/jpeg', 3521226, '{\"source\":\"google_drive\",\"drive_id\":\"1VsUIpsuDZ4sgVSN8xZI_AE-KFj1zpLtT\",\"source_url\":\"https://drive.google.com/open?id=1VsUIpsuDZ4sgVSN8xZI_AE-KFj1zpLtT\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 17
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/17/week-0/1VsUIpsuDZ_17760473970601515760915056775347_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  18, '0 minggu', '2026-04-13', 0, 0,
  'stability/18/week-0/1SgFqciWU__17760475063067185238144511579428_-_Stabtes_Lunaray.jpg', '17760475063067185238144511579428 - Stabtes Lunaray.jpg', 'image/jpeg', 3576701, '{\"source\":\"google_drive\",\"drive_id\":\"1SgFqciWU_hrGhfPIsWVt3QItEOPxgJLg\",\"source_url\":\"https://drive.google.com/open?id=1SgFqciWU_hrGhfPIsWVt3QItEOPxgJLg\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 18
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/18/week-0/1SgFqciWU__17760475063067185238144511579428_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  21, '0 minggu', '2026-04-14', 0, 0,
  'stability/21/week-0/1T0yhZtLp5_17761576884221202210543421724615_-_Stabtes_Lunaray.jpg', '17761576884221202210543421724615 - Stabtes Lunaray.jpg', 'image/jpeg', 3107575, '{\"source\":\"google_drive\",\"drive_id\":\"1T0yhZtLp5svRdh0A6ng6yetr-onX2HlP\",\"source_url\":\"https://drive.google.com/open?id=1T0yhZtLp5svRdh0A6ng6yetr-onX2HlP\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 21
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/21/week-0/1T0yhZtLp5_17761576884221202210543421724615_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  22, '0 minggu', '2026-04-21', 0, 0,
  'stability/22/week-0/1DqHsd5kpX_17767439487261682758302167597251_-_Stabtes_Lunaray.jpg', '17767439487261682758302167597251 - Stabtes Lunaray.jpg', 'image/jpeg', 2656713, '{\"source\":\"google_drive\",\"drive_id\":\"1DqHsd5kpX83YddOnozwuYHzYZMH-7DvI\",\"source_url\":\"https://drive.google.com/open?id=1DqHsd5kpX83YddOnozwuYHzYZMH-7DvI\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 22
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/22/week-0/1DqHsd5kpX_17767439487261682758302167597251_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  31, '0 minggu', '2026-04-27', 0, 0,
  'stability/31/week-0/1I_5dv7XhH_17772794000321092986351172490121_-_Stabtes_Lunaray.jpg', '17772794000321092986351172490121 - Stabtes Lunaray.jpg', 'image/jpeg', 3969517, '{\"source\":\"google_drive\",\"drive_id\":\"1I_5dv7XhHD0tY-vnMAl97zcWCcDvZcxy\",\"source_url\":\"https://drive.google.com/open?id=1I_5dv7XhHD0tY-vnMAl97zcWCcDvZcxy\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 31
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/31/week-0/1I_5dv7XhH_17772794000321092986351172490121_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  32, '0 minggu', '2026-04-27', 0, 0,
  'stability/32/week-0/1CA-XmWIx8_17772794555579092907044343936763_-_Stabtes_Lunaray.jpg', '17772794555579092907044343936763 - Stabtes Lunaray.jpg', 'image/jpeg', 3394401, '{\"source\":\"google_drive\",\"drive_id\":\"1CA-XmWIx89v4d9hOx5nQdmARHJ5D4QPh\",\"source_url\":\"https://drive.google.com/open?id=1CA-XmWIx89v4d9hOx5nQdmARHJ5D4QPh\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 32
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/32/week-0/1CA-XmWIx8_17772794555579092907044343936763_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  50, '0 minggu', '2026-06-19', 0, 0,
  'stability/50/week-0/1leHw8zzf7_17818519154712167571930428457968_-_rnd_lunaray_cahya_abadi.jpg', '17818519154712167571930428457968 - rnd lunaray cahya abadi.jpg', 'image/jpeg', 3708319, '{\"source\":\"google_drive\",\"drive_id\":\"1leHw8zzf72wciHB2Zk-PA10U1cpk7aXP\",\"source_url\":\"https://drive.google.com/open?id=1leHw8zzf72wciHB2Zk-PA10U1cpk7aXP\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 50
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/50/week-0/1leHw8zzf7_17818519154712167571930428457968_-_rnd_lunaray_cahya_abadi.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  51, '0 minggu', '2026-06-19', 0, 0,
  'stability/51/week-0/1-FJ_TM0LC_17818519745609089628004098617746_-_rnd_lunaray_cahya_abadi.jpg', '17818519745609089628004098617746 - rnd lunaray cahya abadi.jpg', 'image/jpeg', 3712085, '{\"source\":\"google_drive\",\"drive_id\":\"1-FJ_TM0LCWg7nr-Nh_hdLYVNWN4QgwjI\",\"source_url\":\"https://drive.google.com/open?id=1-FJ_TM0LCWg7nr-Nh_hdLYVNWN4QgwjI\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 51
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/51/week-0/1-FJ_TM0LC_17818519745609089628004098617746_-_rnd_lunaray_cahya_abadi.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  59, '0 minggu', '2026-06-09', 0, 0,
  'stability/59/week-0/1fc9J-4qy7_17809744639678575041434934579910_-_Stabtes_Lunaray.jpg', '17809744639678575041434934579910 - Stabtes Lunaray.jpg', 'image/jpeg', 3985394, '{\"source\":\"google_drive\",\"drive_id\":\"1fc9J-4qy79rM1wV1Je1z1_v4SXbneB7r\",\"source_url\":\"https://drive.google.com/open?id=1fc9J-4qy79rM1wV1Je1z1_v4SXbneB7r\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 59
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/59/week-0/1fc9J-4qy7_17809744639678575041434934579910_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  85, '0 minggu', '2026-07-10', 0, 0,
  'stability/85/week-0/1FLg5V31z9_17836549325764879531245107211388_-_Stabtes_Lunaray.jpg', '17836549325764879531245107211388 - Stabtes Lunaray.jpg', 'image/jpeg', 2493555, '{\"source\":\"google_drive\",\"drive_id\":\"1FLg5V31z9bNuLqfW28_NS1YbAKg_fsAR\",\"source_url\":\"https://drive.google.com/open?id=1FLg5V31z9bNuLqfW28_NS1YbAKg_fsAR\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 85
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/85/week-0/1FLg5V31z9_17836549325764879531245107211388_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  86, '0 minggu', '2026-07-10', 0, 0,
  'stability/86/week-0/1Mb0w4ROQg_17836550605138941696878653402361_-_Stabtes_Lunaray.jpg', '17836550605138941696878653402361 - Stabtes Lunaray.jpg', 'image/jpeg', 2238191, '{\"source\":\"google_drive\",\"drive_id\":\"1Mb0w4ROQgBkoT8olmOs6m_bqlz9lYmsx\",\"source_url\":\"https://drive.google.com/open?id=1Mb0w4ROQgBkoT8olmOs6m_bqlz9lYmsx\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 86
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/86/week-0/1Mb0w4ROQg_17836550605138941696878653402361_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  88, '0 minggu', '2026-07-10', 0, 0,
  'stability/88/week-0/1RfdFrV6av_17836553604648327400613706971703_-_Stabtes_Lunaray.jpg', '17836553604648327400613706971703 - Stabtes Lunaray.jpg', 'image/jpeg', 2936895, '{\"source\":\"google_drive\",\"drive_id\":\"1RfdFrV6avBVVNE0vjebY2UEP4YEq-4C5\",\"source_url\":\"https://drive.google.com/open?id=1RfdFrV6avBVVNE0vjebY2UEP4YEq-4C5\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 88
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/88/week-0/1RfdFrV6av_17836553604648327400613706971703_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  91, '0 minggu', '2026-07-10', 0, 0,
  'stability/91/week-0/1Lt2ud4ALw_17836558443701014901473289908479_-_Stabtes_Lunaray.jpg', '17836558443701014901473289908479 - Stabtes Lunaray.jpg', 'image/jpeg', 2794561, '{\"source\":\"google_drive\",\"drive_id\":\"1Lt2ud4ALwHm8VGwROAQ7q8s9v5RiOTWW\",\"source_url\":\"https://drive.google.com/open?id=1Lt2ud4ALwHm8VGwROAQ7q8s9v5RiOTWW\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 91
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/91/week-0/1Lt2ud4ALw_17836558443701014901473289908479_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  92, '0 minggu', '2026-07-10', 0, 0,
  'stability/92/week-0/1zw3SFAP5V_17836562096123112956705732565543_-_Stabtes_Lunaray.jpg', '17836562096123112956705732565543 - Stabtes Lunaray.jpg', 'image/jpeg', 2783105, '{\"source\":\"google_drive\",\"drive_id\":\"1zw3SFAP5VvptOI0a0Dqt7CML23vCtosB\",\"source_url\":\"https://drive.google.com/open?id=1zw3SFAP5VvptOI0a0Dqt7CML23vCtosB\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 92
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/92/week-0/1zw3SFAP5V_17836562096123112956705732565543_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  100, '0 minggu', '2026-07-06', 0, 0,
  'stability/100/week-0/1pw-1huD8y_17833061161222316234306880643632_-_Stabtes_Lunaray.jpg', '17833061161222316234306880643632 - Stabtes Lunaray.jpg', 'image/jpeg', 3417935, '{\"source\":\"google_drive\",\"drive_id\":\"1pw-1huD8ym4cB-PCrlY3S1ocEA0556U0\",\"source_url\":\"https://drive.google.com/open?id=1pw-1huD8ym4cB-PCrlY3S1ocEA0556U0\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 100
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/100/week-0/1pw-1huD8y_17833061161222316234306880643632_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  118, '0 minggu', '2026-07-24', 0, 0,
  'stability/118/week-0/1ZeYIqUaE2_17848635855846199325275220046698_-_Stabtes_Lunaray.jpg', '17848635855846199325275220046698 - Stabtes Lunaray.jpg', 'image/jpeg', 4074415, '{\"source\":\"google_drive\",\"drive_id\":\"1ZeYIqUaE28fTFEciO5E15y0RnHLC6dFF\",\"source_url\":\"https://drive.google.com/open?id=1ZeYIqUaE28fTFEciO5E15y0RnHLC6dFF\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 118
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/118/week-0/1ZeYIqUaE2_17848635855846199325275220046698_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  122, '0 minggu', '2026-07-24', 0, 0,
  'stability/122/week-0/1toCyRyxNQ_17848638565632998036031423243665_-_Stabtes_Lunaray.jpg', '17848638565632998036031423243665 - Stabtes Lunaray.jpg', 'image/jpeg', 3379244, '{\"source\":\"google_drive\",\"drive_id\":\"1toCyRyxNQF8E9gNoggZopUvyvKhkVy2m\",\"source_url\":\"https://drive.google.com/open?id=1toCyRyxNQF8E9gNoggZopUvyvKhkVy2m\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 122
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/122/week-0/1toCyRyxNQ_17848638565632998036031423243665_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  6, '0 minggu', '2026-07-29', 0, 0,
  'stability/6/week-0/1JDDJQwBO7_17853150169203263148410155066237_-_Stabtes_Lunaray.jpg', '17853150169203263148410155066237 - Stabtes Lunaray.jpg', 'image/jpeg', 3103788, '{\"source\":\"google_drive\",\"drive_id\":\"1JDDJQwBO7MJKSt6DhiFu8otuwEgrqzJs\",\"source_url\":\"https://drive.google.com/open?id=1JDDJQwBO7MJKSt6DhiFu8otuwEgrqzJs\",\"imported_at\":\"2026-10-23 10:02:37\"}', 2, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 6
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/6/week-0/1JDDJQwBO7_17853150169203263148410155066237_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  6, '4 minggu', '2026-08-27', 4, 4,
  'stability/6/week-4/1DoFzj7r02_IMG-20261015-WA0011_-_Stabtes_Lunaray.jpg', 'IMG-20261015-WA0011 - Stabtes Lunaray.jpg', 'image/jpeg', 166379, '{\"source\":\"google_drive\",\"drive_id\":\"1DoFzj7r02lB7wC_s2Uvz5P2lUoTLQRQ0\",\"source_url\":\"https://drive.google.com/open?id=1DoFzj7r02lB7wC_s2Uvz5P2lUoTLQRQ0\",\"imported_at\":\"2026-10-23 10:02:37\"}', 2, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 6
    AND `point_type_weeks` = 4
    AND `file_path` = 'stability/6/week-4/1DoFzj7r02_IMG-20261015-WA0011_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  6, '8 minggu', '2026-09-24', 8, 8,
  'stability/6/week-8/1WkwvuY3uH_IMG-20261014-WA0003_-_Stabtes_Lunaray.jpg', 'IMG-20261014-WA0003 - Stabtes Lunaray.jpg', 'image/jpeg', 66979, '{\"source\":\"google_drive\",\"drive_id\":\"1WkwvuY3uHVRr91-6dkt-dG_bU6JMKiwW\",\"source_url\":\"https://drive.google.com/open?id=1WkwvuY3uHVRr91-6dkt-dG_bU6JMKiwW\",\"imported_at\":\"2026-10-23 10:02:37\"}', 2, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 6
    AND `point_type_weeks` = 8
    AND `file_path` = 'stability/6/week-8/1WkwvuY3uH_IMG-20261014-WA0003_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  127, '0 minggu', '2026-08-03', 0, 0,
  'stability/127/week-0/1nNAsXqUOS_17857438751901071115682304761173_-_Stabtes_Lunaray.jpg', '17857438751901071115682304761173 - Stabtes Lunaray.jpg', 'image/jpeg', 4039448, '{\"source\":\"google_drive\",\"drive_id\":\"1nNAsXqUOS-6SWrZTJLJ9Egk1u2qSqa9X\",\"source_url\":\"https://drive.google.com/open?id=1nNAsXqUOS-6SWrZTJLJ9Egk1u2qSqa9X\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 127
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/127/week-0/1nNAsXqUOS_17857438751901071115682304761173_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  130, '0 minggu', '2026-08-03', 0, 0,
  'stability/130/week-0/10xrV30NhB_17857441356124711953816600578070_-_Stabtes_Lunaray.jpg', '17857441356124711953816600578070 - Stabtes Lunaray.jpg', 'image/jpeg', 3602285, '{\"source\":\"google_drive\",\"drive_id\":\"10xrV30NhBeiypLKD4Ed7VxL-b67ltkKC\",\"source_url\":\"https://drive.google.com/open?id=10xrV30NhBeiypLKD4Ed7VxL-b67ltkKC\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 130
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/130/week-0/10xrV30NhB_17857441356124711953816600578070_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  133, '0 minggu', '2026-08-03', 0, 0,
  'stability/133/week-0/10LRDP2Zbk_17857443547237061101489995266842_-_Stabtes_Lunaray.jpg', '17857443547237061101489995266842 - Stabtes Lunaray.jpg', 'image/jpeg', 3599784, '{\"source\":\"google_drive\",\"drive_id\":\"10LRDP2Zbkw9jZ_cH0Zxw8hHNh3SQlbp-\",\"source_url\":\"https://drive.google.com/open?id=10LRDP2Zbkw9jZ_cH0Zxw8hHNh3SQlbp-\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 133
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/133/week-0/10LRDP2Zbk_17857443547237061101489995266842_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  136, '0 minggu', '2026-08-07', 0, 0,
  'stability/136/week-0/1rtkxIR9jA_17860870051446110627972591420815_-_Stabtes_Lunaray.jpg', '17860870051446110627972591420815 - Stabtes Lunaray.jpg', 'image/jpeg', 3617016, '{\"source\":\"google_drive\",\"drive_id\":\"1rtkxIR9jAfVwBtn_KN_cJc1S6M7HvT9J\",\"source_url\":\"https://drive.google.com/open?id=1rtkxIR9jAfVwBtn_KN_cJc1S6M7HvT9J\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 136
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/136/week-0/1rtkxIR9jA_17860870051446110627972591420815_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  8, '0 minggu', '2026-10-01', 0, 0,
  'stability/8/week-0/1dT5Se9XfV_IMG_20260917_142233_-_Stabtes_Lunaray.jpg', 'IMG_20260917_142233 - Stabtes Lunaray.jpg', 'image/jpeg', 2763514, '{\"source\":\"google_drive\",\"drive_id\":\"1dT5Se9XfVFupNresMcRHw9VmtgBjHezM\",\"source_url\":\"https://drive.google.com/open?id=1dT5Se9XfVFupNresMcRHw9VmtgBjHezM\",\"imported_at\":\"2026-10-23 10:02:37\"}', 1, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 8
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/8/week-0/1dT5Se9XfV_IMG_20260917_142233_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  4, '0 minggu', '2026-10-12', 0, 0,
  'stability/4/week-0/1JhnEi-zy0_IMG_20261009_165222_-_Stabtes_Lunaray.jpg', 'IMG_20261009_165222 - Stabtes Lunaray.jpg', 'image/jpeg', 3301667, '{\"source\":\"google_drive\",\"drive_id\":\"1JhnEi-zy0WG8e6X_aUaVRx8sol9UYd-m\",\"source_url\":\"https://drive.google.com/open?id=1JhnEi-zy0WG8e6X_aUaVRx8sol9UYd-m\",\"imported_at\":\"2026-10-23 10:02:37\"}', 2, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 4
    AND `point_type_weeks` = 0
    AND `file_path` = 'stability/4/week-0/1JhnEi-zy0_IMG_20261009_165222_-_Stabtes_Lunaray.jpg'
);

INSERT INTO `t_stability_detail_files` (
  `stability_header_id`, `point_type`, `actual_date`, `point_type_weeks`, `week`,
  `file_path`, `file_name`, `mime_type`, `size`, `meta`, `order`, `print_visible`,
  `created_at`, `updated_at`
) SELECT
  4, '1 minggu', '2026-09-16', 1, 1,
  'stability/4/week-1/1C5u6Fs0xN_IMG-20261015-WA0010_-_Stabtes_Lunaray.jpg', 'IMG-20261015-WA0010 - Stabtes Lunaray.jpg', 'image/jpeg', 495661, '{\"source\":\"google_drive\",\"drive_id\":\"1C5u6Fs0xNLxcEiUPy6yG-rzoiVUXdXEA\",\"source_url\":\"https://drive.google.com/open?id=1C5u6Fs0xNLxcEiUPy6yG-rzoiVUXdXEA\",\"imported_at\":\"2026-10-23 10:02:37\"}', 2, 1,
  '2026-10-23 10:02:37', '2026-10-23 10:02:37'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `t_stability_detail_files`
  WHERE `stability_header_id` = 4
    AND `point_type_weeks` = 1
    AND `file_path` = 'stability/4/week-1/1C5u6Fs0xN_IMG-20261015-WA0010_-_Stabtes_Lunaray.jpg'
);

COMMIT;

-- Validasi setelah import:
-- SELECT COUNT(*) AS total FROM `t_stability_detail_files` WHERE `meta` LIKE '%"source": "google_drive"%';
