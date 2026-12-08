<?php

/**
 * SiteGround Site Tools Client
 *
 * Communicates with SiteGround's caching daemon via UNIX domain socket.
 *
 * The communication protocol (UNIX socket path, JSON request format, and API
 * parameters) was learned by studying SiteGround's "Speed Optimizer" plugin
 * for WordPress (formerly SG CachePress), which is published under the
 * GNU General Public License v3 by SiteGround (https://siteground.com).
 * Source reviewed via: https://github.com/WordpressPluginDirectory/sg-cachepress
 *
 * No code was copied from the WordPress plugin. This implementation was
 * written from scratch for Joomla, informed by an understanding of the
 * server-side API. This is permitted under the GPL's freedom to study
 * how a program works (GPL Freedom 1).
 *
 * @package     Cybersalt.Plugin.System.SgCache
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\SgCache;

\defined('_JEXEC') or die;

class SiteToolsClient
{
    /**
     * Path to the SiteGround Site Tools UNIX socket.
     */
    private const SOCKET_PATH = '/chroot/tmp/site-tools.sock';

    /**
     * Check whether we are running on a SiteGround server.
     */
    public static function isSiteGround(): bool
    {
        return file_exists(self::SOCKET_PATH);
    }

    /**
     * Whether the caching daemon's socket accepts a connection. Sends
     * nothing.
     */
    public static function canConnect(): bool
    {
        if (!self::isSiteGround()) {
            return false;
        }

        $fp = self::connect(3);
        if ($fp === false) {
            return false;
        }

        fclose($fp);

        return true;
    }

    /**
     * Open a connection to the caching daemon's socket. A failure is logged
     * (with PHP's warning, if any) instead of being shown on the page.
     *
     * @param int $timeout  Connect timeout in seconds.
     *
     * @return resource|false
     */
    private static function connect(int $timeout)
    {
        $errno   = 0;
        $errstr  = '';
        $warning = '';

        set_error_handler(static function (int $severity, string $message) use (&$warning): bool {
            $warning = $message;

            return true;
        });

        try {
            $fp = stream_socket_client('unix://' . self::SOCKET_PATH, $errno, $errstr, $timeout);
        } finally {
            restore_error_handler();
        }

        if ($fp === false) {
            Logger::error('socket_connect_failed', [
                'path'    => self::SOCKET_PATH,
                'errno'   => $errno,
                'errstr'  => $errstr,
                'warning' => $warning,
            ]);

            return false;
        }

        return $fp;
    }

    /**
     * Flush the dynamic cache for a given hostname and path pattern.
     *
     * @param string $hostname  The site hostname (without www.)
     * @param string $path      The path regex pattern, e.g. "/some-page/(.*)"
     *
     * @return bool True on success, false on failure.
     */
    public static function flushDynamicCache(string $hostname, string $path): bool
    {
        // Validate hostname — only allow valid domain characters
        if (empty($hostname) || !preg_match('/^[a-zA-Z0-9\-\.]+$/', $hostname)) {
            Logger::error('invalid_hostname', ['hostname' => $hostname]);
            return false;
        }

        // Validate path — must start with / and only contain safe characters + regex suffix
        if (empty($path) || !preg_match('#^/[a-zA-Z0-9/_\-\.&;=?]*(\(\.\*\))?$#', $path)) {
            Logger::error('invalid_path', ['path' => $path]);
            return false;
        }

        Logger::info('flush_request', [
            'hostname' => $hostname,
            'path'     => $path,
        ]);

        $args = [
            'api'      => 'domain-all',
            'cmd'      => 'update',
            'settings' => ['json' => 1],
            'params'   => [
                'flush_cache' => '1',
                'id'          => $hostname,
                'path'        => $path,
            ],
        ];

        $result = self::callSiteToolsClient($args);

        if ($result === false) {
            Logger::error('flush_failed', [
                'hostname' => $hostname,
                'path'     => $path,
                'reason'   => 'Socket call returned false',
            ]);
            return false;
        }

        if (isset($result['err_code'])) {
            Logger::error('flush_error', [
                'hostname'  => $hostname,
                'path'      => $path,
                'err_code'  => $result['err_code'],
                'err_msg'   => $result['err_msg'] ?? '',
            ]);
            return false;
        }

        Logger::info('flush_success', [
            'hostname' => $hostname,
            'path'     => $path,
            'response' => $result,
        ]);

        return true;
    }

    /**
     * Send a request to the SiteGround Site Tools daemon via UNIX socket.
     *
     * @param array $args  The request payload.
     *
     * @return array|false Decoded JSON response, or false on failure.
     */
    private static function callSiteToolsClient(array $args): array|false
    {
        if (!file_exists(self::SOCKET_PATH)) {
            Logger::warning('socket_missing', [
                'path' => self::SOCKET_PATH,
                'note' => 'Not running on SiteGround',
            ]);
            return false;
        }

        Logger::debug('socket_connect', ['path' => self::SOCKET_PATH]);

        $fp = self::connect(5);

        if ($fp === false) {
            return false;
        }

        $request = json_encode([
            'api'      => $args['api'],
            'cmd'      => $args['cmd'],
            'params'   => $args['params'],
            'settings' => $args['settings'],
        ]);

        Logger::debug('socket_send', ['request' => $request]);

        fwrite($fp, $request . "\n");

        $response = fgets($fp, 32 * 1024);

        fclose($fp);

        if (empty($response)) {
            Logger::error('socket_empty_response', ['request' => $request]);
            return false;
        }

        Logger::debug('socket_response', ['response' => $response]);

        try {
            $decoded = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            Logger::error('socket_invalid_json', [
                'response' => $response,
                'error'    => $e->getMessage(),
            ]);
            return false;
        }

        if (!\is_array($decoded)) {
            Logger::error('socket_invalid_json', ['response' => $response]);
            return false;
        }

        return $decoded;
    }
}
