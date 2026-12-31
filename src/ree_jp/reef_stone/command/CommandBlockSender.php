<?php

namespace ree_jp\reef_stone\command;

use pocketmine\command\CommandSender;
use pocketmine\lang\Language;
use pocketmine\lang\Translatable;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\PermissibleBase;
use pocketmine\permission\PermissibleDelegateTrait;
use pocketmine\Server;
use ree_jp\reef_stone\block\CommandBlock;
use ree_jp\reef_stone\block\tile\CommandBlockTile;

/**
 * コマンドブロックから実行したコマンドの実行者。
 * バニラと同じく OP 権限を持ち、出力はブロックの lastOutput に溜める。
 */
class CommandBlockSender implements CommandSender
{
    use PermissibleDelegateTrait;

    public function __construct(
        private CommandBlockTile $tile,
        private CommandBlock $block
    )
    {
        $this->perm = new PermissibleBase([DefaultPermissions::ROOT_OPERATOR => true]);
    }

    public function getLanguage(): Language
    {
        return Server::getInstance()->getLanguage();
    }

    public function sendMessage(Translatable|string $message): void
    {
        if ($message instanceof Translatable) {
            $message = $this->getLanguage()->translate($message);
        }
        $this->tile->appendOutput($message);
    }

    public function getServer(): Server
    {
        return Server::getInstance();
    }

    public function getName(): string
    {
        return "CommandBlock";
    }

    public function getScreenLineHeight(): int
    {
        return 1;
    }

    public function setScreenLineHeight(?int $height): void
    {
    }
}
