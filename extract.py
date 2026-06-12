import zipfile
import xml.etree.ElementTree as ET

docx_path = r'c:\xampp\htdocs\metricas\Planificacion_Dashboard_PowerBI.docx'
with zipfile.ZipFile(docx_path) as docx:
    xml_content = docx.read('word/document.xml')

tree = ET.XML(xml_content)
TEXT = '{http://schemas.openxmlformats.org/wordprocessingml/2006/main}t'

with open('extracted.txt', 'w', encoding='utf-8') as f:
    f.write('\n'.join(node.text for node in tree.iter(TEXT) if node.text))
