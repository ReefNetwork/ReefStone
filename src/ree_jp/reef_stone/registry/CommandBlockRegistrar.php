<?php

namespace ree_jp\reef_stone\registry;

use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\BlockTypeInfo;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\block\tile\TileFactory;
use pocketmine\data\bedrock\block\BlockStateNames;
use pocketmine\data\bedrock\block\BlockTypeNames;
use pocketmine\data\bedrock\block\convert\BlockStateReader;
use pocketmine\data\bedrock\block\convert\BlockStateWriter;
use pocketmine\inventory\CreativeCategory;
use pocketmine\inventory\CreativeInventory;
use pocketmine\item\StringToItemParser;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use ree_jp\reef_stone\block\CommandBlock;
use ree_jp\reef_stone\block\tile\CommandBlockTile;

/**
 * コマンドブロックをバニラのブロック名（minecraft:command_block 等）で登録する。
 *
 * Customies は使わない:
 *  - クライアントはバニラのブロックとして描画するのでリソースパックが要らない
 *  - 旧ワールドの minecraft:command_block（旧 id 137）をそのまま読み込める
 */
final class CommandBlockRegistrar
{
    private function __construct()
    {
    }

    public static function register(): void
    {
        TileFactory::getInstance()->register(CommandBlockTile::class, [
            "CommandBlock",
            BlockTypeNames::COMMAND_BLOCK,
            BlockTypeNames::REPEATING_COMMAND_BLOCK,
            BlockTypeNames::CHAIN_COMMAND_BLOCK,
        ]);

        foreach ([
                     [CommandBlock::MODE_IMPULSE, BlockTypeNames::COMMAND_BLOCK, "Command Block", "command_block"],
                     [CommandBlock::MODE_REPEATING, BlockTypeNames::REPEATING_COMMAND_BLOCK, "Repeating Command Block", "repeating_command_block"],
                     [CommandBlock::MODE_CHAIN, BlockTypeNames::CHAIN_COMMAND_BLOCK, "Chain Command Block", "chain_command_block"],
                 ] as [$mode, $blockName, $displayName, $itemAlias]) {
            $prototype = new CommandBlock(
                new BlockIdentifier(BlockTypeIds::newId(), CommandBlockTile::class),
                $displayName,
                new BlockTypeInfo(BlockBreakInfo::indestructible()),
                $mode
            );
            RuntimeBlockStateRegistry::getInstance()->register($prototype);
            GlobalBlockStateHandlers::getSerializer()->map($prototype, static function (CommandBlock $block) use ($blockName): BlockStateWriter {
                return BlockStateWriter::create($blockName)
                    ->writeFacingDirection($block->getFacing())
                    ->writeBool(BlockStateNames::CONDITIONAL_BIT, $block->isConditional());
            });
            GlobalBlockStateHandlers::getDeserializer()->map($blockName, static function (BlockStateReader $in) use ($prototype): CommandBlock {
                $block = clone $prototype;
                $block->setFacing($in->readFacingDirection());
                $block->setConditional($in->readBool(BlockStateNames::CONDITIONAL_BIT));
                return $block;
            });
            StringToItemParser::getInstance()->registerBlock($itemAlias, static fn() => clone $prototype);
            CreativeInventory::getInstance()->add($prototype->asItem(), CreativeCategory::ITEMS);
        }
    }
}
