import csv

def generate_sql(input_file, output_file):
    with open(input_file, 'r', encoding='utf-8') as csvfile:
        reader = csv.DictReader(csvfile)

        with open(output_file, 'w', encoding='utf-8') as sqlfile:
            for row in reader:
                name = row['Name'].replace("'", "''")
                address = row['Address'].replace("'", "''")
                phone = row['Phone']
                email = row['Email']
                category = row['Category']
                type_ = row['Type']

                sql = f"""INSERT INTO blood_banks (name, address, phone, email, category, type)
VALUES ('{name}', '{address}', '{phone}', '{email}', '{category}', '{type_}');\n"""
                
                sqlfile.write(sql)

generate_sql('BloodBanks_Merged.csv', 'inserts.sql')
