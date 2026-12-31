<?php

namespace ree_jp\reef_stone;

use customiesdevs\customies\block\CustomiesBlockFactory;
use customiesdevs\customies\block\Material;
use customiesdevs\customies\block\Model;
use customiesdevs\customies\item\CreativeInventoryInfo;
use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\BlockTypeInfo;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use ree_jp\reef_stone\registry\CommandBlockRegistrar;
use ree_jp\reef_stone\block\BlockRedstoneCable;
use ree_jp\reef_stone\block\BlockRedstoneCableBind;
use ree_jp\reef_stone\block\BlockRedstoneCableStraight;
use ree_jp\reef_stone\block\BlockRedstoneWirelessReceive;
use ree_jp\reef_stone\block\BlockRedstoneWirelessSend;
use ree_jp\reef_stone\store\SignalStore;
use ree_jp\reef_stone\store\WirelessStore;

class ReefStonePlugin extends PluginBase
{
    private static array $coolTime = [];
    public static ReefStonePlugin $plugin;

    public function onEnable(): void
    {
        self::$plugin = $this;
        $this->init();

        $this->getServer()->getPluginManager()->registerEvents(new EventListener(), $this);
    }

    private function init(): void
    {
        CableSignalManager::init();
        SignalStore::init($this->getDataFolder() . "signal_store.json");
        WirelessStore::init($this->getDataFolder() . "wireless_block.json");

        $creativeInfo = new CreativeInventoryInfo(CreativeInventoryInfo::CATEGORY_ITEMS, CreativeInventoryInfo::NONE);
        $legacyIdentifiers = [];

        foreach ([
                     new CustomiesBlock("白色のレッドストーンケーブル", "reefd_stone:redstone_cable_white", BlockRedstoneCable::class, "redstone_cable_white"),
                     new CustomiesBlock("オレンジ色のレッドストーンケーブル", "reefd_stone:redstone_cable_orange", BlockRedstoneCable::class, "redstone_cable_orange"),
                     new CustomiesBlock("青紫色のレッドストーンケーブル", "reefd_stone:redstone_cable_magenta", BlockRedstoneCable::class, "redstone_cable_magenta"),
                     new CustomiesBlock("空色のレッドストーンケーブル", "reefd_stone:redstone_cable_light_blue", BlockRedstoneCable::class, "redstone_cable_light_blue"),
                     new CustomiesBlock("黄色のレッドストーンケーブル", "reefd_stone:redstone_cable_yellow", BlockRedstoneCable::class, "redstone_cable_yellow"),
                     new CustomiesBlock("黄緑色のレッドストーンケーブル", "reefd_stone:redstone_cable_lime", BlockRedstoneCable::class, "redstone_cable_lime"),
                     new CustomiesBlock("ピンクのレッドストーンケーブル", "reefd_stone:redstone_cable_pink", BlockRedstoneCable::class, "redstone_cable_pink"),
                     new CustomiesBlock("灰色のレッドストーンケーブル", "reefd_stone:redstone_cable_gray", BlockRedstoneCable::class, "redstone_cable_gray"),
                     new CustomiesBlock("薄灰色のレッドストーンケーブル", "reefd_stone:redstone_cable_light_gray", BlockRedstoneCable::class, "redstone_cable_light_gray"),
                     new CustomiesBlock("青緑色のレッドストーンケーブル", "reefd_stone:redstone_cable_cyan", BlockRedstoneCable::class, "redstone_cable_cyan"),
                     new CustomiesBlock("紫色のレッドストーンケーブル", "reefd_stone:redstone_cable_purple", BlockRedstoneCable::class, "redstone_cable_purple"),
                     new CustomiesBlock("青色のレッドストーンケーブル", "reefd_stone:redstone_cable_blue", BlockRedstoneCable::class, "redstone_cable_blue"),
                     new CustomiesBlock("茶色のレッドストーンケーブル", "reefd_stone:redstone_cable_brown", BlockRedstoneCable::class, "redstone_cable_brown"),
                     new CustomiesBlock("緑色のレッドストーンケーブル", "reefd_stone:redstone_cable_green", BlockRedstoneCable::class, "redstone_cable_green"),
                     new CustomiesBlock("赤色のレッドストーンケーブル", "reefd_stone:redstone_cable_red", BlockRedstoneCable::class, "redstone_cable_red"),
                     new CustomiesBlock("黒色のレッドストーンケーブル", "reefd_stone:redstone_cable_black", BlockRedstoneCable::class, "redstone_cable_black"),

                     new CustomiesBlock("レッドストーン無線送信機", "reefd_stone:redstone_wireless_send", BlockRedstoneWirelessSend::class, "redstone_wireless_send"),
                     new CustomiesBlock("レッドストーン無線受信機", "reefd_stone:redstone_wireless_receive", BlockRedstoneWirelessReceive::class, "redstone_wireless_receive"),

                     new CustomiesBlock("レッドストーンケーブル結合機", "reefd_stone:redstone_cable_bind", BlockRedstoneCableBind::class, "redstone_cable_bind"),

                     new CustomiesBlock("白色の直進レッドストーンケーブル", "reefd_stone:redstone_cable_straight_white", BlockRedstoneCableStraight::class,
                         "redstone_cable_straight_white",
                         [new Material(Material::TARGET_ALL, "redstone_cable_straight_white", Material::RENDER_METHOD_ALPHA_TEST),
                             new Material(Material::TARGET_NORTH, "redstone_cable_white", Material::RENDER_METHOD_ALPHA_TEST),
                             new Material(Material::TARGET_SOUTH, "redstone_cable_white", Material::RENDER_METHOD_ALPHA_TEST),
                             new Material(Material::TARGET_EAST, "redstone_cable_straight_white_east", Material::RENDER_METHOD_ALPHA_TEST),
                             new Material(Material::TARGET_WEST, "redstone_cable_straight_white_west", Material::RENDER_METHOD_ALPHA_TEST)]),
                 ] as $customies) {
            $class = $customies->class;
            $name = $customies->name;
            $texture = $customies->texture;
            $materials = $customies->materials;
            $id = BlockTypeIds::newId();
            $model = new Model(count($materials) > 0 ? $materials : [new Material(Material::TARGET_ALL, $texture, Material::RENDER_METHOD_ALPHA_TEST)]);
            CustomiesBlockFactory::getInstance()->registerBlock(
                static fn() => new $class(new BlockIdentifier($id), $name, new BlockTypeInfo(BlockBreakInfo::instant()), $texture, $materials),
                $customies->identifier,
                $model,
                $creativeInfo
            );
            $legacyIdentifiers[] = $customies->identifier;
        }

        // 旧バージョン（PMMP 4.x の Customies）で保存されたチャンクは
        // {"name": "<identifier>", "oldid": N, "val": meta} の形式で書かれている。
        // そのまま読むと "Unknown legacy block string ID" になり unknown に置換されるため、
        // 自分自身のブロック名について legacy 名 -> 現行 state の対応を登録しておく。
        $legacyUpgrader = GlobalBlockStateHandlers::getUpgrader()->getBlockIdMetaUpgrader();
        foreach ($legacyIdentifiers as $legacyIdentifier) {
            try {
                $legacyUpgrader->addIdMetaToStateMapping(
                    $legacyIdentifier,
                    0,
                    BlockStateData::current($legacyIdentifier, [])
                );
            } catch (\InvalidArgumentException) {
                // 既に登録済み（他プラグインや二重ロード）なら何もしない
            }
        }

        // このフォークには CommandBlock のブロック実装が無いため、旧ワールドに残っている
        // minecraft:command_block は読み込み時に "Unknown block ID" エラーになる。
        // 自前のコマンドブロック（バニラ名で登録）で受け止める。
        CommandBlockRegistrar::register();
    }



    static function coolTime(string $xuid): bool
    {
        if (isset(self::$coolTime[$xuid])) {
            return false;
        } else {
            self::$coolTime[$xuid] = "a";
            self::$plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function () use ($xuid): void {
                unset(self::$coolTime[$xuid]);
            }), 3);
            return true;
        }
    }

    public function onDisable(): void
    {
        SignalStore::$instance->saveData();
    }
}

class CustomiesBlock
{
    /**
     * @param Material[] $materials per-face textures; empty means use a single $texture for all faces
     */
    public function __construct(public string $name, public string $identifier, public string $class, public string $texture, public array $materials = [])
    {
    }
}