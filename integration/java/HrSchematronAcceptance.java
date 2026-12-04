import java.nio.file.*;
import java.security.MessageDigest;
import java.util.HexFormat;
import javax.xml.transform.dom.DOMSource;
import org.w3c.dom.*;
import com.helger.schematron.xslt.SchematronResourceSCH;

/** Izolirana integracijska provjera originalnih HR pravila. Nije fiskalni prihvat. */
public class HrSchematronAcceptance {
    static void pin(Path path,String expected) throws Exception {
        if(!Files.isRegularFile(path)||Files.size(path)>2_000_000||!expected.equals(HexFormat.of().formatHex(MessageDigest.getInstance("SHA-256").digest(Files.readAllBytes(path)))))throw new IllegalArgumentException("Neodobrena pravila");
    }
    public static void main(String[] args) throws Exception {
        if(args.length!=2)throw new IllegalArgumentException("HR_RULES INVOICE_XML");
        Path rules=Path.of(args[0]).toRealPath();
        pin(rules,"ec80647ffab65bb7d0c91f96aaa30fd1f9b50d8b59f1bee96d01cfed54d4bcc2");
        pin(rules.getParent().resolve("codelist/HR-CIUS-EXT-EN16931-UBL-codes.sch"),"9ea60aedc68eb46be421f277df7462780d16d1528e7f9a9bdd9ef2ac9123a41a");
        var invoice=CisSignatureAcceptance.parse(Path.of(args[1]));
        var resource=SchematronResourceSCH.fromFile(rules.toFile());
        if(!resource.isValidSchematron())throw new IllegalStateException("HR pravila nisu kompilirana");
        Document result=resource.applySchematronValidation(new DOMSource(invoice));
        String svrl="http://purl.oclc.org/dsdl/svrl";
        if(result==null||!svrl.equals(result.getDocumentElement().getNamespaceURI())||!"schematron-output".equals(result.getDocumentElement().getLocalName())||result.getElementsByTagNameNS(svrl,"fired-rule").getLength()==0)throw new IllegalStateException("Nema izvršenih pravila");
        var failures=result.getElementsByTagNameNS(svrl,"failed-assert");
        System.out.println("HR Schematron: "+failures.getLength()+" neuspjelih pravila");
        for(int i=0;i<failures.getLength();i++){Element e=(Element)failures.item(i);System.out.println(e.getAttribute("id")+" "+e.getAttribute("flag"));}
        if(failures.getLength()>0)System.exit(2);
    }
}
