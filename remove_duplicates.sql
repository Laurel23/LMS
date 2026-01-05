-- SQL script to remove duplicate entries in the 'resources' table based on 'title' and 'resource_type'
-- Keeps the record with the lowest id and deletes others

DELETE r1 FROM resources r1
INNER JOIN resources r2 
WHERE 
    r1.id > r2.id
    AND r1.title = r2.title
    AND r1.resource_type = r2.resource_type;
