<?php

/**
 * Class CustAttrSchemaModel
 * 
 * Manages global custom plant attribute schemas
 */ 
class CustAttrSchemaModel extends \Asatru\Database\Model {
    /**
     * @return mixed
     * @throws \Exception
     */
    public static function getAll($filter_active = true)
    {
        try {
            if ($filter_active) {
                return static::raw('SELECT * FROM `@THIS` WHERE active = 1');
            } else {
                return static::raw('SELECT * FROM `@THIS`');
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $label
     * @param $datatype
     * @param $options_id
     * @return void
     * @throws \Exception
     */
    public static function addSchema($label, $datatype, $options_id = null)
    {
        try {
            if (static::schemaExists($label)) {
                throw new \Exception(__('app.schema_attribute_already_exists'));
            }

            // Validate that select/multiselect types have an options_id
            if (in_array($datatype, ['select', 'multiselect']) && empty($options_id)) {
                throw new \Exception(__('app.options_required_for_select'));
            }

            static::raw('INSERT INTO `@THIS` (label, datatype, options_id, active) VALUES(?, ?, ?, 1)', [
                $label, $datatype, $options_id
            ]);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $id
     * @param $label
     * @param $datatype
     * @param $active
     * @param $options_id
     * @return void
     * @throws \Exception
     */
    public static function editSchema($id, $label, $datatype, $active, $options_id = null)
    {
        try {
            $existing = static::raw('SELECT * FROM `@THIS` WHERE label = ? AND id != ?', [$label, $id])->first();
            if ($existing) {
                throw new \Exception(__('app.schema_attribute_already_exists'));
            }

            // Validate that select/multiselect types have an options_id
            if (in_array($datatype, ['select', 'multiselect']) && empty($options_id)) {
                throw new \Exception(__('app.options_required_for_select'));
            }

            $item = static::raw('SELECT * FROM `@THIS` WHERE id = ?', [$id])->first();

            static::raw('UPDATE `@THIS` SET label = ?, datatype = ?, options_id = ?, active = ? WHERE id = ?', [
                $label, $datatype, $options_id, $active, $id
            ]);

            CustPlantAttrModel::removeDataTypeAll($item->get('label'), $item->get('datatype'));
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Get option set for a schema
     * 
     * @param $id
     * @return mixed
     * @throws \Exception
     */
    public static function getOptionsForSchema($id)
    {
        try {
            $schema = static::raw('SELECT * FROM `@THIS` WHERE id = ?', [$id])->first();
            if (!$schema || !$schema->get('options_id')) {
                return null;
            }

            return CustAttrOptionsModel::getById($schema->get('options_id'));
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $label
     * @return bool
     * @throws \Exception
     */
    public static function schemaExists($label)
    {
        try {
            $count = static::raw('SELECT COUNT(*) AS count FROM `@THIS` WHERE label = ? LIMIT 1', [$label])->first()->get('count');
            
            return $count > 0;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $id
     * @return void
     * @throws \Exception
     */
    public static function removeSchema($id)
    {
        try {
            static::raw('DELETE FROM `@THIS` WHERE id = ?', [$id]);
        } catch (\Exception $e) {
            throw $e;
        }
    }
}