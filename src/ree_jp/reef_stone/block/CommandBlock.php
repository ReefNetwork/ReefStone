<?php

namespace ree_jp\reef_stone\block;

use bbo51dog\bboform\element\Input;
use bbo51dog\bboform\element\Label;
use bbo51dog\bboform\element\Toggle;
use bbo51dog\bboform\form\ClosureCustomForm;
use pocketmine\block\Block;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\Opaque;
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\item\Item;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\BlockTransaction;
use ree_jp\reef_stone\block\tile\CommandBlockTile;
use ree_jp\reef_stone\ReefStonePlugin;
use tedo0627\redstonecircuit\block\BlockPowerHelper;
use tedo0627\redstonecircuit\block\IRedstoneComponent;
use tedo0627\redstonecircuit\block\RedstoneComponentTrait;
use function is_numeric;
use function max;
use function min;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;

/**
 * コマンドブロック（インパルス / リピート / チェーン）。
 *
 * バニラと同じブロック名（minecraft:command_block 等）とブロックステート
 * （facing_direction / conditional_bit）で登録するので、
 *  - クライアントはバニラのテクスチャをそのまま描画する（リソースパック不要）
 *  - 旧ワールドに残っている minecraft:command_block もそのまま読み込める
 * コマンドや遅延などの設定は CommandBlockTile（id: CommandBlock）に保存する。
 */
class CommandBlock extends Opaque implements IRedstoneComponent
{
    use RedstoneComponentTrait;

    public const MODE_IMPULSE = 0;
    public const MODE_REPEATING = 1;
    public const MODE_CHAIN = 2;

    private int $mode;
    private int $facing = Facing::DOWN;
    private bool $conditional = false;

    public function __construct(BlockIdentifier $idInfo, string $name, BlockTypeInfo $typeInfo, int $mode)
    {
        parent::__construct($idInfo, $name, $typeInfo);
        $this->mode = $mode;
    }

    public function getMode(): int
    {
        return $this->mode;
    }

    public function getFacing(): int
    {
        return $this->facing;
    }

    /** @return $this */
    public function setFacing(int $facing): self
    {
        Facing::validate($facing);
        $this->facing = $facing;
        return $this;
    }

    public function isConditional(): bool
    {
        return $this->conditional;
    }

    /** @return $this */
    public function setConditional(bool $conditional): self
    {
        $this->conditional = $conditional;
        return $this;
    }

    protected function describeBlockOnlyState(RuntimeDataDescriber $w): void
    {
        $w->facing($this->facing);
        $w->bool($this->conditional);
    }

    public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null): bool
    {
        if ($player !== null) {
            $this->facing = Facing::opposite($player->getHorizontalFacing());
        }
        return parent::place($tx, $item, $blockReplace, $blockClicked, $face, $clickVector, $player);
    }

    public function writeStateToWorld(): void
    {
        parent::writeStateToWorld();
        $tile = $this->getTile();
        if ($tile !== null) {
            // バニラ互換のため、ブロックステートの conditional をタイルにも写す
            $tile->setConditional($this->conditional);
        }
    }

    public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []): bool
    {
        if ($player === null) {
            return false;
        }
        if (!ReefStonePlugin::coolTime($player->getXuid())) {
            return true;
        }
        if (!$player->getServer()->isOp($player->getName())) {
            $player->sendPopup("§cコマンドブロックを編集するにはOP権限が必要です");
            return true;
        }

        $tile = $this->getTile();
        if ($tile === null) {
            return true;
        }
        $tile->setLastTriggerName($player->getName());

        $modeName = match ($this->mode) {
            self::MODE_REPEATING => "リピート",
            self::MODE_CHAIN => "チェーン",
            default => "インパルス",
        };
        $output = $tile->getLastOutput();
        if (strlen($output) > 200) {
            $output = substr($output, 0, 200) . "…";
        }
        $label = new Label(
            "§6" . $modeName . "コマンドブロック§r (" . $this->getPosition()->getFloorX() . ", " . $this->getPosition()->getFloorY() . ", " . $this->getPosition()->getFloorZ() . ")"
            . ($output !== "" ? "\n§7前回の出力:§r " . $output : "")
            . "\n§8セレクター: @p(近い人) @a(全員) @r(ランダム) @s(操作した人) 例: @p[r=10]"
        );
        $commandInput = new Input("コマンド", "例: say hello @p", $tile->getCommand());
        $delayInput = new Input("遅延 (tick)", "0", (string) $tile->getTickDelay());
        $conditionalToggle = new Toggle("条件付き (前のコマンドブロックが成功した時だけ実行)", $this->conditional);
        $autoToggle = new Toggle("常時実行 (リピートコマンドブロックのみ)", $tile->isAuto());

        $form = (new ClosureCustomForm(function () use ($commandInput, $delayInput, $conditionalToggle, $autoToggle, $player, $tile): void {
            $command = trim($commandInput->getValue());
            if (str_starts_with($command, "/")) {
                $command = ltrim(substr($command, 1));
            }
            $tile->setCommand($command);

            $delay = $delayInput->getValue();
            $tile->setTickDelay(is_numeric($delay) ? max(0, min(32767, (int) $delay)) : 0);
            $tile->setAuto($autoToggle->getValue());

            $block = clone $this;
            $block->setConditional($conditionalToggle->getValue());
            $world = $this->getPosition()->getWorld();
            if ($world->isInWorld($this->getPosition()->getFloorX(), $this->getPosition()->getFloorY(), $this->getPosition()->getFloorZ())) {
                $world->setBlock($this->getPosition(), $block);
            }
            if ($this->mode === self::MODE_REPEATING && $autoToggle->getValue()) {
                // 常時実行にしたら、その場でループを始める
                $tile->startTicking();
            }
            $player->sendPopup("§aコマンドブロックを保存しました");
        }))->setTitle("Command Block");
        $form->addElements($label, $commandInput, $delayInput, $conditionalToggle, $autoToggle);
        $player->sendForm($form);

        return true;
    }

    public function onRedstoneUpdate(): void
    {
        $tile = $this->getTile();
        if ($tile === null) {
            return;
        }

        $powered = BlockPowerHelper::isPowered($this);
        if ($powered === $tile->isPowered()) {
            return;
        }
        $tile->setPowered($powered);

        if ($this->mode === self::MODE_REPEATING) {
            if ($powered || $tile->isAuto()) {
                $tile->startTicking();
            }
            return;
        }

        if ($this->mode !== self::MODE_IMPULSE || !$powered) {
            // チェーンは前のコマンドブロックから駆動される
            return;
        }

        $tile->scheduleImpulse($tile->getTickDelay(), $this);
    }

    public function onScheduledUpdate(): void
    {
        $tile = $this->getTile();
        if ($tile !== null) {
            $tile->onScheduledUpdate($this);
        }
    }

    public function getTile(): ?CommandBlockTile
    {
        if (!$this->getPosition()->isValid()) {
            return null;
        }
        $tile = $this->getPosition()->getWorld()->getTile($this->getPosition());
        return $tile instanceof CommandBlockTile ? $tile : null;
    }
}
