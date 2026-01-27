<?php

/**
 * Class CustPlantAttrModel
 * 
 * Manages custom plant specific attributes
 */ 
class CustPlantAttrModel extends \Asatru\Database\Model {
    static $data_types = [
        'bool',
        'int',
        'double',
        'string',
        'datetime',
        'select',
        'multiselect'
    ];

    /**
     * @param $plantId
     * @return mixed
     * @throws \Exception
     */
    public static function getForPlant($plantId)
    {
        try {
            $result = [];

            $globals = CustAttrSchemaModel::getAll()?->asArray();

            $data = static::raw('SELECT * FROM `@THIS` WHERE plant = ?', [$plantId]);
            foreach ($data as $item) {
                $entry = new stdClass();
                $entry->id = $item->get('id');
                $entry->plant = $item->get('plant');
                $entry->label = $item->get('label');
                $entry->datatype = $item->get('datatype');
                $entry->content = static::interpretContent($item->get('content'), $item->get('datatype'));
                $entry->global = UtilsModule::in_array_stdclass($item->get('label'), $globals, 'label');
                
                // Get options_id from schema if this is a global attribute
                $entry->options_id = null;
                if ($entry->global && is_array($globals)) {
                    foreach ($globals as $global) {
                        if ($global['label'] === $entry->label) {
                            $entry->options_id = $global['options_id'] ?? null;
                            break;
                        }
                    }
                }

                $result[] = $entry;
            }
            
            if (is_array($globals)) {
                foreach ($globals as $global) {
                    if (!UtilsModule::in_array_stdclass($global['label'], $result, 'label')) {
                        $entry = new stdClass();
                        $entry->id = 0;
                        $entry->plant = $plantId;
                        $entry->label = $global['label'];
                        $entry->datatype = $global['datatype'];
                        $entry->content = null;
                        $entry->global = true;
                        $entry->options_id = $global['options_id'] ?? null;

                        $result[] = $entry;
                    }
                }
            }

            return $result;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $content
     * @param $datatype
     * @return mixed
     * @throws \Exception
     */
    public static function interpretContent($content, $datatype)
    {
        try {
            if (!in_array($datatype, self::$data_types)) {
                throw new \Exception('Invalid data type: ' . $datatype);
            }

            if ($datatype === 'bool') {
                return (bool)$content;
            } else if ($datatype === 'int') {
                return (int)$content;
            } else if ($datatype === 'double') {
                return (double)$content;
            } else if ($datatype === 'string') {
                return (string)$content;
            } else if ($datatype === 'datetime') {
                return date('Y-m-d', strtotime((string)$content));
            } else if ($datatype === 'select') {
                // Single selection - store as string
                return (string)$content;
            } else if ($datatype === 'multiselect') {
                // Multiple selection - store as JSON array
                if (is_array($content)) {
                    return json_encode($content);
                } else if (is_string($content)) {
                    // Check if it's already valid JSON
                    $decoded = json_decode($content, true);
                    if (is_array($decoded)) {
                        return $content; // Already valid JSON
                    }
                    return json_encode([$content]); // Wrap single value in array
                }
                return json_encode([]);
            } else {
                return null;
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Get multiselect content as array
     * 
     * @param $content
     * @return array
     */
    public static function getMultiselectAsArray($content)
    {
        if (empty($content)) {
            return [];
        }
        
        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param $plant
     * @param $label
     * @param $datatype
     * @param $content
     * @param $api
     * @return int
     * @throws \Exception
     */
    public static function addAttribute($plant, $label, $datatype, $content, $api = false)
    {
        try {
            if (!$api) {
                $user = UserModel::getAuthUser();
                if (!$user) {
                    throw new \Exception('Invalid user');
                }
            }

            $processedContent = static::interpretContent($content, $datatype);
            
            static::raw('INSERT INTO `@THIS` (plant, label, datatype, content) VALUES(?, ?, ?, ?)', [
                $plant, $label, $datatype, $processedContent
            ]);

            if (!$api) {
                // Convert array content to string for logging
                $logContent = is_array($content) ? implode(', ', $content) : $content;
                LogModel::addLog($user->get('id'), $plant, '[add] ' . $label . ' (' . $datatype . ')', $logContent, url('/plants/details/' . $plant));
            }

            $new_entry = static::raw('SELECT * FROM `@THIS` ORDER BY id DESC LIMIT 1')->first();
            
            return ($new_entry) ? $new_entry->get('id') : 0;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $id
     * @param $plant
     * @param $label
     * @param $datatype
     * @param $content
     * @param $api
     * @return void
     * @throws \Exception
     */
    public static function editAttribute($id, $plant, $label, $datatype, $content, $api = false)
    {
        try {
            if (!$api) {
                $user = UserModel::getAuthUser();
                if (!$user) {
                    throw new \Exception('Invalid user');
                }
            }

            $exists = static::raw('SELECT * FROM `@THIS` WHERE id = ?', [$id])->first();
            if (!$exists) {
                $id = static::addAttribute($plant, $label, $datatype, $content);
                return; // addAttribute already handles the insert and logging
            }
            
            $processedContent = static::interpretContent($content, $datatype);
            
            static::raw('UPDATE `@THIS` SET label = ?, datatype = ?, content = ? WHERE id = ?', [
                $label, $datatype, $processedContent, $id
            ]);

            if (!$api) {
                // Convert array content to string for logging
                $logContent = is_array($content) ? implode(', ', $content) : $content;
                LogModel::addLog($user->get('id'), $plant, '[edit] ' . $label . ' (' . $datatype . ')', $logContent, url('/plants/details/' . $plant));
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $id
     * @param $api
     * @return void
     * @throws \Exception
     */
    public static function removeAttribute($id, $api = false)
    {
        try {
            if (!$api) {
                $user = UserModel::getAuthUser();
                if (!$user) {
                    throw new \Exception('Invalid user');
                }
            }

            $item = static::raw('SELECT * FROM `@THIS` WHERE id = ?', [$id])->first();
            if (!$item) {
                throw new \Exception('Custom plant attribute not found: ' . $id);
            }

            static::raw('DELETE FROM `@THIS` WHERE id = ?', [$id]);

            if (!$api) {
                LogModel::addLog($user->get('id'), $item->get('plant'), '[remove] ' . $item->get('label') . ' (' . $item->get('datatype') . ')', $item->get('content'), url('/plants/details/' . $item->get('plant')));
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $expression
     * @return mixed
     * @throws \Exception
     */
    public static function performSearch($expression)
    {
        try {
            return static::raw('SELECT * FROM `@THIS` WHERE CONVERT(content USING ' . env('DB_CHARSET', 'utf8') . ') LIKE ?', ['%' . $expression . '%']);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $plant
     * @param $label
     * @return int
     * @throws \Exception
     */
    public static function getAttrIdOfPlant($plant, $label)
    {
        try {
            $item = static::raw('SELECT * FROM `@THIS` WHERE plant = ? AND label = ?', [$plant, $label])->first();
            if ($item) {
                return $item->get('id');
            }

            return 0;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $label
     * @param $datatype
     * @return void
     * @throws \Exception
     */
    public static function editDataTypeAll($label, $datatype)
    {
        try {
            static::raw('UPDATE `@THIS` SET content = NULL, datatype = ? WHERE label = ?', [$datatype, $label]);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param $label
     * @param $datatype
     * @return void
     * @throws \Exception
     */
    public static function removeDataTypeAll($label, $datatype)
    {
        try {
            static::raw('DELETE FROM `@THIS` WHERE label = ? AND datatype = ?', [$label, $datatype]);
        } catch (\Exception $e) {
            throw $e;
        }
    }
}