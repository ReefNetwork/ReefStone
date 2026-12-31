<?php

namespace ree_jp\reef_stone\command;

use pocketmine\math\Vector3;
use pocketmine\player\Player;
use function array_map;
use function array_slice;
use function count;
use function explode;
use function in_array;
use function is_numeric;
use function preg_match;
use function shuffle;
use function str_contains;
use function strcasecmp;
use function strtolower;
use function trim;
use function usort;

/**
 * コマンドブロックのコマンドで使えるターゲットセレクター。
 *
 * PMMP のコマンドはターゲットセレクターを解釈しないので、コマンドを実行する前に
 * ここでプレイヤー名へ展開する。
 *
 *   @p  一番近いプレイヤー
 *   @a  全プレイヤー
 *   @r  ランダムなプレイヤー
 *   @s  このコマンドブロックを最後に操作したプレイヤー
 *   @e  全プレイヤー（PMMP のコマンドはプレイヤーしか対象にできないので @a と同じ扱い）
 *
 * 引数: r=半径 / rm=最小半径 / c=人数 / name=名前 / type=player
 * 未対応の引数が付いていた場合は「誰にも一致しない」を返す（意図しない相手に実行しないため）。
 */
final class SelectorResolver
{
    private const PATTERN = '/^@([pares])(?:\[(.*)\])?$/s';

    private function __construct()
    {
    }

    public static function isSelector(string $token): bool
    {
        return preg_match(self::PATTERN, trim($token)) === 1;
    }

    /**
     * @param Player[] $players
     * @param Player|null $trigger @s が指すプレイヤー
     * @return Player[]
     */
    public static function match(string $selector, array $players, Vector3 $origin, ?object $trigger = null): array
    {
        if (preg_match(self::PATTERN, trim($selector), $matches) !== 1) {
            return [];
        }
        $type = $matches[1];
        $rawArguments = $matches[2] ?? "";

        if ($type === "s") {
            return $trigger !== null ? [$trigger] : [];
        }

        $arguments = self::parseArguments($rawArguments);
        if ($arguments === null) {
            return [];
        }

        $candidates = [];
        foreach ($players as $player) {
            if (isset($arguments["name"]) && strcasecmp($player->getName(), $arguments["name"]) !== 0) {
                continue;
            }
            if (isset($arguments["type"]) && !in_array(strtolower($arguments["type"]), ["player", "minecraft:player"], true)) {
                continue;
            }
            $distance = $player->getPosition()->distance($origin);
            if (isset($arguments["r"]) && $distance > $arguments["r"]) {
                continue;
            }
            if (isset($arguments["rm"]) && $distance < $arguments["rm"]) {
                continue;
            }
            $candidates[] = [$distance, $player];
        }

        if ($type === "r") {
            shuffle($candidates);
        } else {
            usort($candidates, static fn(array $a, array $b): int => $a[0] <=> $b[0]);
        }

        $defaultLimit = ($type === "p" || $type === "r") ? 1 : count($candidates);
        $limit = $arguments["c"] ?? $defaultLimit;

        return array_map(
            static fn(array $candidate) => $candidate[1],
            array_slice($candidates, 0, $limit)
        );
    }

    /**
     * @return array{r?: float, rm?: float, c?: int, name?: string, type?: string}|null null は未対応の引数
     */
    private static function parseArguments(string $raw): ?array
    {
        $raw = trim($raw);
        if ($raw === "") {
            return [];
        }

        $result = [];
        foreach (explode(",", $raw) as $part) {
            $part = trim($part);
            if ($part === "") {
                continue;
            }
            if (!str_contains($part, "=")) {
                return null;
            }
            [$key, $value] = explode("=", $part, 2);
            $key = strtolower(trim($key));
            $value = trim($value, " \t\"'");

            switch ($key) {
                case "r":
                case "rm":
                    if (!is_numeric($value)) {
                        return null;
                    }
                    $result[$key] = (float) $value;
                    break;
                case "c":
                    if (!is_numeric($value)) {
                        return null;
                    }
                    $result[$key] = max(1, (int) $value);
                    break;
                case "name":
                case "type":
                    $result[$key] = $value;
                    break;
                default:
                    return null;
            }
        }

        return $result;
    }
}
