<?php
/**
 * Backup-only entry. APPLY and data release stay false.
 * Token and host paths are not provisioned. This file cannot run a backup until
 * the parent replaces TOKEN_NOT_PROVISIONED and the empty path pins in private,
 * after review. No backup has been taken by this build.
 * Do not reuse job full-backup-only-20261107, expiry 1794117600, or token digest
 * 10019d90d2b220f72f2f45b6361bab26e259dc4050788fea8cca28c0b8eb04c7.
 * Do not reuse backup sha256 246f8108cd693b5532a322f507b98b33f85a945bc7af526dfbfd6d17877cc3d6
 * or 700f2c6ddd94b72ce37aee77cffaa381371004f8fddf67ee6eb69a95b328b1d0
 * or any archive whose hash begins dcd46701.
 */
declare(strict_types=1);
const RELEASE_ENABLED = false;
const APPLY_ENABLED = false;
const TOKEN_SHA = 'TOKEN_NOT_PROVISIONED';
const EXPIRES = 1794333600;
const EXPECTED_LIB_SHA256 = '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333';
const EXPECTED_ABSPATH = '';
const EXPECTED_DOCROOT = '';
const EXTERNAL_PRIVATE_BASE = '';
const PRIVATE_JOB_DIRNAME = '';
header('Content-Type: application/json; charset=utf-8');
http_response_code(409);
echo json_encode(array(
    'status' => 'UNCONFIGURED',
    'release_enabled' => false,
    'apply_enabled' => false,
    'backup_started' => false,
    'data_flags_enabled' => false,
    'reason' => 'Token, expiry authority, and host paths are not provisioned. No phpMyAdmin export was started: the worker stopped before Go, so there is no export file. A later phpMyAdmin download would still not be the guarded server backup. Fill the pins in private after review. This response is not a backup.',
), JSON_UNESCAPED_SLASHES);
exit;
