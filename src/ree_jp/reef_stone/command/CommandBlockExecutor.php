<?php

namespace ree_jp\reef_stone\command;

use pocketmine\command\utils\CommandStringHelper;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\Server;
use ree_jp\reef_stone\block\CommandBlock;
use ree_jp\reef_stone\block\tile\CommandBlockTile;
use function array_map;
use function count;
use function implode;
use function preg_match;
use function str_replace;
use function str_starts_with;
use function substr;
use function trim;

/**
 * コマンドブロックのコマンドを実行する。
 * セレクター（@p など）をプレイヤー名に展開してから PMMP のコマンドとして投げる。
 */
final class CommandBlockExecutor
{
    /** 1つのコマンドからセレクター展開で作る最大のコマンド数（@a の暴発を抑える） */
    public const MAX_EXPANSIONS = 64;

    private function __construct()
    {
    }

    public static function execute(CommandBlockTile $tile, CommandBlock $block): bool
    {
        $command = trim($tile->getCommand());
        if (str_starts_with($command, "/")) {
            $command = ltrim(substr($command, 1));
        }
        if ($command === "") {
            $tile->appendOutput("§cコマンドが空です");
            return false;
        }

        $world = $block->getPosition()->getWorld();
        $origin = $block->getPosition()->asVector3();

        $trigger = null;
        $triggerName = $tile->getLastTriggerName();
        if ($triggerName !== "") {
            $trigger = Server::getInstance()->getPlayerExact($triggerName);
        }

        $sender = new CommandBlockSender($tile, $block);
        $lines = self::expandSelectors($command, $world->getPlayers(), $origin, $trigger);
        if ($lines === null) {
            $tile->appendOutput("§cセレクターに一致するプレイヤーが見つかりませんでした");
            return false;
        }

        $success = false;
        foreach ($lines as $line) {
            if (Server::getInstance()->dispatchCommand($sender, $line)) {
                $success = true;
            }
        }
        return $success;
    }

    /**
     * コマンド文字列のセレクターをプレイヤー名に展開し、実行するコマンド行の一覧を返す。
     * 一致するプレイヤーがいないセレクターがある場合は null を返す。
     *
     * @param Player[] $players
     * @param Player|null $trigger @s が指すプレイヤー
     * @return string[]|null
     */
    public static function expandSelectors(string $command, array $players, Vector3 $origin, ?object $trigger): ?array
    {
        $tokens = CommandStringHelper::parseQuoteAware($command);
        if ($tokens === []) {
            return null;
        }

        $combinations = [[]];
        foreach ($tokens as $token) {
            if (SelectorResolver::isSelector($token)) {
                $matched = SelectorResolver::match($token, $players, $origin, $trigger);
                if ($matched === []) {
                    return null;
                }
                $values = [];
                foreach ($matched as $player) {
                    $values[] = self::quote($player->getName());
                }
            } else {
                $values = [self::quote($token)];
            }

            $next = [];
            foreach ($combinations as $combination) {
                foreach ($values as $value) {
                    $next[] = [...$combination, $value];
                    if (count($next) >= self::MAX_EXPANSIONS) {
                        break;
                    }
                }
                if (count($next) >= self::MAX_EXPANSIONS) {
                    break;
                }
            }
            $combinations = $next;
        }

        return array_map(static fn(array $parts): string => implode(" ", $parts), $combinations);
    }

    private static function quote(string $token): string
    {
        if ($token === "" || preg_match('/[\s"]/', $token) !== 1) {
            return $token;
        }
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $token) . '"';
    }
}
